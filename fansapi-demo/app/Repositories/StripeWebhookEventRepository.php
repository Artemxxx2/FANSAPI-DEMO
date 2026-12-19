<?php

namespace App\Repositories;

use App\Enums\StripeWebhookEventStatus;
use App\Models\StripeWebhookEvent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

class StripeWebhookEventRepository
{
    /**
     * @return Collection<int, StripeWebhookEvent>
     */
    public function getLatest(int $limit = 100): Collection
    {
        return StripeWebhookEvent::latest()->limit($limit)->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function firstOrCreateByEventId(string $stripeEventId, array $attributes): StripeWebhookEvent
    {
        try {
            return StripeWebhookEvent::firstOrCreate(
                ['stripe_event_id' => $stripeEventId],
                $attributes,
            );
        } catch (UniqueConstraintViolationException) {
            return StripeWebhookEvent::where('stripe_event_id', $stripeEventId)->firstOrFail();
        }
    }

    public function lockById(int $id): ?StripeWebhookEvent
    {
        return StripeWebhookEvent::whereKey($id)->lockForUpdate()->first();
    }

    public function markProcessed(StripeWebhookEvent $event): StripeWebhookEvent
    {
        $event->update([
            'status' => StripeWebhookEventStatus::Processed,
            'processed_at' => now(),
        ]);

        return $event;
    }

    public function markFailed(StripeWebhookEvent $event, string $errorMessage): StripeWebhookEvent
    {
        $event->update([
            'status' => StripeWebhookEventStatus::Failed,
            'error_message' => $errorMessage,
        ]);

        return $event;
    }
}
