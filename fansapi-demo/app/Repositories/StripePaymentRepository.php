<?php

namespace App\Repositories;

use App\Enums\StripePaymentStatus;
use App\Models\StripePayment;

class StripePaymentRepository
{
    public function findBySessionId(string $sessionId): ?StripePayment
    {
        return StripePayment::where('stripe_session_id', $sessionId)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): StripePayment
    {
        return StripePayment::create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(StripePayment $payment, array $attributes): StripePayment
    {
        $payment->update($attributes);

        return $payment->fresh();
    }

    public function markExpiredBySessionId(string $sessionId): int
    {
        return StripePayment::where('stripe_session_id', $sessionId)
            ->where('status', StripePaymentStatus::Pending)
            ->update(['status' => StripePaymentStatus::Expired]);
    }

    public function markSucceededByPaymentIntentId(string $paymentIntentId): int
    {
        return StripePayment::where('stripe_payment_intent_id', $paymentIntentId)
            ->update([
                'status' => StripePaymentStatus::Succeeded,
                'paid_at' => now(),
            ]);
    }

    public function markFailedByPaymentIntentId(string $paymentIntentId): int
    {
        return StripePayment::where('stripe_payment_intent_id', $paymentIntentId)
            ->update(['status' => StripePaymentStatus::Failed]);
    }
}
