<?php

namespace App\DTO\Stripe;

use App\Enums\StripePaymentStatus;
use App\Enums\StripeSessionPaymentStatus;
use App\Models\StripePayment;
use Carbon\CarbonInterface;
use Stripe\Checkout\Session;

final readonly class StripePaymentSyncData
{
    public function __construct(
        public StripePaymentStatus $status,
        public ?string $paymentIntentId,
        public ?string $customerEmail,
        public ?CarbonInterface $paidAt,
    ) {}

    public static function fromSession(Session $session, StripePayment $payment): self
    {
        $isPaid = StripeSessionPaymentStatus::tryFrom($session->payment_status ?? '') === StripeSessionPaymentStatus::Paid;

        return new self(
            status: $isPaid
                ? StripePaymentStatus::Succeeded
                : (StripePaymentStatus::tryFrom($session->status ?? '') ?? $payment->status),
            paymentIntentId: is_string($session->payment_intent)
                ? $session->payment_intent
                : $payment->stripe_payment_intent_id,
            customerEmail: $session->customer_details->email ?? $payment->customer_email,
            paidAt: $isPaid ? ($payment->paid_at ?? now()) : $payment->paid_at,
        );
    }

    /**
     * @param  array<string, mixed>  $object
     */
    public static function fromWebhookObject(array $object, StripePayment $payment): self
    {
        $isPaid = StripeSessionPaymentStatus::tryFrom((string) ($object['payment_status'] ?? '')) === StripeSessionPaymentStatus::Paid;
        $paymentIntentId = $object['payment_intent'] ?? null;
        $customerEmail = $object['customer_details']['email'] ?? null;

        return new self(
            status: $isPaid ? StripePaymentStatus::Succeeded : $payment->status,
            paymentIntentId: is_string($paymentIntentId)
                ? $paymentIntentId
                : $payment->stripe_payment_intent_id,
            customerEmail: is_string($customerEmail)
                ? $customerEmail
                : $payment->customer_email,
            paidAt: $isPaid ? ($payment->paid_at ?? now()) : $payment->paid_at,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'stripe_payment_intent_id' => $this->paymentIntentId,
            'customer_email' => $this->customerEmail,
            'paid_at' => $this->paidAt,
        ];
    }
}
