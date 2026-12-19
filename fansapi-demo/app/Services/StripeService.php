<?php

namespace App\Services;

use App\DTO\Stripe\StripeCheckoutSessionData;
use App\DTO\Stripe\StripePaymentSyncData;
use App\Enums\StripePaymentStatus;
use App\Enums\StripeWebhookEventStatus;
use App\Models\StripePayment;
use App\Models\StripeWebhookEvent;
use App\Repositories\StripePaymentRepository;
use App\Repositories\StripeWebhookEventRepository;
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
     * Create a Stripe Checkout Session and persist a pending StripePayment record.
     */
    public function createCheckoutSession(string $currency, float $amount): StripePayment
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
     * Store and process a verified Stripe webhook event idempotently.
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

        if (! $event->wasRecentlyCreated) {
            return ['event' => $event, 'duplicate' => true];
        }

        Log::info('Stripe webhook received.', [
            'stripe_event_id' => $event->stripe_event_id,
            'type' => $event->type,
        ]);

        try {
            $this->webhookDispatcher->dispatch($event->type, $payload);
            $this->webhookEventRepository->markProcessed($event);
        } catch (Throwable $e) {
            $this->webhookEventRepository->markFailed($event, $e->getMessage());

            Log::error('Stripe webhook processing failed.', [
                'stripe_event_id' => $event->stripe_event_id,
                'type' => $event->type,
                'error' => $e->getMessage(),
            ]);
        }

        return ['event' => $event, 'duplicate' => false];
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
