<?php

namespace App\Repositories;

use App\Enums\StripePaymentStatus;
use App\Models\StripePayment;
use Illuminate\Database\Eloquent\Collection;

class StripePaymentRepository
{
    /**
     * @return Collection<int, StripePayment>
     */
    public function getLatest(int $limit = 100): Collection
    {
        return StripePayment::latest()->limit($limit)->get();
    }

    public function findBySessionId(string $sessionId): ?StripePayment
    {
        return StripePayment::where('stripe_session_id', $sessionId)->first();
    }

    public function lockById(int $id): ?StripePayment
    {
        return StripePayment::whereKey($id)->lockForUpdate()->first();
    }

    /**
     * @return Collection<int, StripePayment>
     */
    public function getPendingOlderThan(int $minutes = 10, int $limit = 100): Collection
    {
        return StripePayment::where('status', StripePaymentStatus::Pending)
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->oldest()
            ->limit($limit)
            ->get();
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
            ->whereIn('status', StripePaymentStatus::allowedFrom(StripePaymentStatus::Expired))
            ->update(['status' => StripePaymentStatus::Expired]);
    }

    public function markSucceededByPaymentIntentId(string $paymentIntentId): int
    {
        return StripePayment::where('stripe_payment_intent_id', $paymentIntentId)
            ->whereIn('status', StripePaymentStatus::allowedFrom(StripePaymentStatus::Succeeded))
            ->update([
                'status' => StripePaymentStatus::Succeeded,
                'paid_at' => now(),
            ]);
    }

    public function markFailedByPaymentIntentId(string $paymentIntentId): int
    {
        return StripePayment::where('stripe_payment_intent_id', $paymentIntentId)
            ->whereIn('status', StripePaymentStatus::allowedFrom(StripePaymentStatus::Failed))
            ->update(['status' => StripePaymentStatus::Failed]);
    }

    public function markRefundedByPaymentIntentId(string $paymentIntentId): int
    {
        return StripePayment::where('stripe_payment_intent_id', $paymentIntentId)
            ->whereIn('status', StripePaymentStatus::allowedFrom(StripePaymentStatus::Refunded))
            ->update(['status' => StripePaymentStatus::Refunded]);
    }

    public function markRefunded(StripePayment $payment): StripePayment
    {
        return $this->update($payment, ['status' => StripePaymentStatus::Refunded]);
    }
}
