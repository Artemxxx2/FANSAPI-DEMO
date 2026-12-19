<?php

namespace App\Services;

use App\DTO\Stripe\StripePaymentSyncData;
use App\Repositories\StripePaymentRepository;

class StripeWebhookEventDispatcher
{
    public function __construct(
        private readonly StripePaymentRepository $paymentRepository,
    ) {}

    /**
     * Dispatch a Stripe webhook event to its handler using an event-to-method map.
     *
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(string $type, array $payload): void
    {
        $object = $payload['data']['object'] ?? null;

        if (! is_array($object)) {
            return;
        }

        $handlers = [
            'checkout.session.completed' => $this->handleCheckoutSessionCompleted(...),
            'checkout.session.expired' => $this->handleCheckoutSessionExpired(...),
            'payment_intent.succeeded' => $this->handlePaymentIntentSucceeded(...),
            'payment_intent.payment_failed' => $this->handlePaymentIntentFailed(...),
            'charge.refunded' => $this->handleChargeRefunded(...),
        ];

        $handler = $handlers[$type] ?? null;

        if ($handler !== null) {
            $handler($object);
        }
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function extractObjectId(array $object): ?string
    {
        $id = $object['id'] ?? null;

        return is_string($id) ? $id : null;
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleCheckoutSessionCompleted(array $object): void
    {
        $sessionId = $this->extractObjectId($object);

        if ($sessionId === null) {
            return;
        }

        $payment = $this->paymentRepository->findBySessionId($sessionId);

        if (! $payment) {
            return;
        }

        $syncData = StripePaymentSyncData::fromWebhookObject($object, $payment);
        $this->paymentRepository->update($payment, $syncData->toArray());
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleCheckoutSessionExpired(array $object): void
    {
        $sessionId = $this->extractObjectId($object);

        if ($sessionId !== null) {
            $this->paymentRepository->markExpiredBySessionId($sessionId);
        }
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handlePaymentIntentSucceeded(array $object): void
    {
        $paymentIntentId = $this->extractObjectId($object);

        if ($paymentIntentId !== null) {
            $this->paymentRepository->markSucceededByPaymentIntentId($paymentIntentId);
        }
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handlePaymentIntentFailed(array $object): void
    {
        $paymentIntentId = $this->extractObjectId($object);

        if ($paymentIntentId !== null) {
            $this->paymentRepository->markFailedByPaymentIntentId($paymentIntentId);
        }
    }

    /**
     * @param  array<string, mixed>  $object
     */
    private function handleChargeRefunded(array $object): void
    {
        if (($object['refunded'] ?? false) !== true) {
            return;
        }

        $paymentIntentId = $object['payment_intent'] ?? null;

        if (is_string($paymentIntentId) && $paymentIntentId !== '') {
            $this->paymentRepository->markRefundedByPaymentIntentId($paymentIntentId);
        }
    }
}
