<?php

namespace App\Services;

use App\DTO\Stripe\StripeCheckoutSessionData;
use App\DTO\Stripe\StripePaymentSyncData;
use App\Enums\StripePaymentStatus;
use App\Enums\StripeWebhookEventStatus;
use App\Jobs\ProcessStripeWebhookJob;
use App\Models\StripePayment;
use App\Models\StripeWebhookEvent;
use App\Repositories\StripePaymentRepository;
use App\Repositories\StripeWebhookEventRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stripe\StripeClient;
use Throwable;

class StripeService
{
    public function __construct(
        private readonly StripePaymentRepository $paymentRepository,
        private readonly StripeWebhookEventRepository $webhookEventRepository,
        private readonly StripeWebhookEventDispatcher $webhookDispatcher,
    ) {}

    public function findPaymentBySessionId(string $sessionId): ?StripePayment
    {
        return $this->paymentRepository->findBySessionId($sessionId);
    }

    /**
     * @return Collection<int, StripePayment>
     */
    public function getLatestPayments(int $limit = 100)
    {
        return $this->paymentRepository->getLatest($limit);
    }

    /**
     * @return Collection<int, StripeWebhookEvent>
     */
    public function getLatestWebhookEvents(int $limit = 100)
    {
        return $this->webhookEventRepository->getLatest($limit);
    }

    /**
     * Issue a full refund for a succeeded Stripe payment and mark it refunded in DB.
     */
    public function refundPayment(StripePayment $payment): StripePayment
    {
        $paymentIntentId = $payment->stripe_payment_intent_id;

        if (! is_string($paymentIntentId) || $paymentIntentId === '') {
            throw new RuntimeException('Payment does not have a Stripe PaymentIntent ID.');
        }

        if ($payment->status !== StripePaymentStatus::Succeeded) {
            throw new RuntimeException('Only succeeded payments can be refunded.');
        }

        $this->makeClient()->refunds->create(
            ['payment_intent' => $paymentIntentId],
            ['idempotency_key' => 'refund_'.$paymentIntentId],
        );

        return DB::transaction(function () use ($payment): StripePayment {
            $locked = $this->paymentRepository->lockById($payment->id);

            if (! $locked || $locked->status === StripePaymentStatus::Refunded) {
                return $locked ?? $payment;
            }

            if (! $locked->status->canTransitionTo(StripePaymentStatus::Refunded)) {
                return $locked;
            }

            return $this->paymentRepository->markRefunded($locked);
        });
    }

    /**
     * Create a Stripe Checkout Session and persist a pending StripePayment record.
     */
    public function createCheckoutSession(string $currency, string $amount): StripePayment
    {
        $sessionData = StripeCheckoutSessionData::fromInput($currency, $amount);
        $session = $this->makeClient()->checkout->sessions->create($sessionData->toStripePayload());

        return $this->paymentRepository->create([
            'stripe_session_id' => $session->id,
            'stripe_payment_intent_id' => is_string($session->payment_intent) ? $session->payment_intent : null,
            'currency' => $sessionData->currency,
            'amount' => $sessionData->amount,
            'amount_minor' => $sessionData->amountMinor,
            'status' => StripePaymentStatus::Pending,
            'checkout_url' => $session->url,
            'metadata' => [
                'source' => 'stripe_checkout',
            ],
        ]);
    }

    /**
     * Refresh a pending payment status directly from Stripe API.
     */
    public function syncPaymentFromStripe(StripePayment $payment): StripePayment
    {
        try {
            $session = $this->makeClient()->checkout->sessions->retrieve($payment->stripe_session_id, []);
            $syncData = StripePaymentSyncData::fromSession($session, $payment);

            return $this->paymentRepository->update($payment, $syncData->toArray());
        } catch (Throwable $e) {
            Log::warning('Failed to sync Stripe session on return.', [
                'session_id' => $payment->stripe_session_id,
                'error' => $e->getMessage(),
            ]);

            return $payment;
        }
    }

    /**
     * Persist a verified Stripe webhook event idempotently and dispatch async processing.
     *
     * @param  array<string, mixed>  $payload
     * @return array{event: StripeWebhookEvent, duplicate: bool}
     */
    public function processWebhookPayload(array $payload, ?string $signatureHeader): array
    {
        $event = $this->webhookEventRepository->firstOrCreateByEventId(
            (string) $payload['id'],
            [
                'type' => (string) $payload['type'],
                'api_version' => isset($payload['api_version']) && is_string($payload['api_version'])
                    ? $payload['api_version']
                    : null,
                'status' => StripeWebhookEventStatus::Received,
                'livemode' => (bool) ($payload['livemode'] ?? false),
                'payload' => $payload,
                'signature' => $signatureHeader,
            ],
        );

        $shouldRetry = ! $event->wasRecentlyCreated && $event->status === StripeWebhookEventStatus::Failed;

        if (! $event->wasRecentlyCreated && ! $shouldRetry) {
            return ['event' => $event, 'duplicate' => true];
        }

        if ($shouldRetry) {
            $event->update([
                'status' => StripeWebhookEventStatus::Received,
                'error_message' => null,
            ]);
        }

        Log::info('Stripe webhook queued for processing.', [
            'stripe_event_id' => $event->stripe_event_id,
            'type' => $event->type,
            'retry' => $shouldRetry,
        ]);

        ProcessStripeWebhookJob::dispatch($event->id);

        return ['event' => $event, 'duplicate' => false];
    }

    /**
     * Process a persisted Stripe webhook event inside a locked DB transaction.
     */
    public function handleQueuedWebhookEvent(int $eventId): void
    {
        DB::transaction(function () use ($eventId): void {
            $lockedEvent = $this->webhookEventRepository->lockById($eventId);

            if (! $lockedEvent || $lockedEvent->status === StripeWebhookEventStatus::Processed) {
                return;
            }

            $this->webhookDispatcher->dispatch($lockedEvent->type, $lockedEvent->payload);
            $this->webhookEventRepository->markProcessed($lockedEvent);
        });
    }

    /**
     * Reconcile pending payments older than the given threshold against Stripe API.
     */
    public function reconcilePendingPayments(int $olderThanMinutes = 10, int $limit = 100): int
    {
        $payments = $this->paymentRepository->getPendingOlderThan($olderThanMinutes, $limit);
        $updated = 0;

        foreach ($payments as $payment) {
            $previousStatus = $payment->status;
            $synced = $this->syncPaymentFromStripe($payment);

            if ($synced->status !== $previousStatus) {
                $updated++;
            }
        }

        Log::info('Stripe payment reconciliation finished.', [
            'checked' => $payments->count(),
            'updated' => $updated,
        ]);

        return $updated;
    }

    /**
     * Re-queue a failed (dead-lettered) webhook event for another attempt.
     */
    public function retryWebhookEvent(StripeWebhookEvent $event): void
    {
        if ($event->status !== StripeWebhookEventStatus::Failed) {
            throw new RuntimeException('Only failed webhook events can be retried.');
        }

        $event->update([
            'status' => StripeWebhookEventStatus::Received,
            'error_message' => null,
        ]);

        ProcessStripeWebhookJob::dispatch($event->id);
    }

    private function makeClient(): StripeClient
    {
        $secret = config('services.stripe.secret');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        return new StripeClient($secret);
    }
}
