<?php

namespace App\Repositories;

use App\Enums\StripeWebhookEventStatus;
use App\Models\StripeWebhookEvent;
use Illuminate\Database\Eloquent\Collection;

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
        return StripeWebhookEvent::firstOrCreate(
            ['stripe_event_id' => $stripeEventId],
            $attributes,
        );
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
