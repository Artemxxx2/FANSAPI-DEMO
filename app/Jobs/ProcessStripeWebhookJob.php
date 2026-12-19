<?php

namespace App\Jobs;

use App\Enums\StripeWebhookEventStatus;
use App\Models\StripeWebhookEvent;
use App\Services\StripeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessStripeWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly int $webhookEventId,
    ) {}

    /**
     * Exponential backoff with jitter (in seconds) between retry attempts.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        $baseDelays = [5, 15, 45, 135];
        $delays = [];

        foreach ($baseDelays as $base) {
            $delays[] = $base + random_int(0, $base);
        }

        return $delays;
    }

    public function handle(StripeService $stripeService): void
    {
        $stripeService->handleQueuedWebhookEvent($this->webhookEventId);
    }

    public function failed(?Throwable $exception): void
    {
        $event = StripeWebhookEvent::find($this->webhookEventId);

        if ($event) {
            $event->update([
                'status' => StripeWebhookEventStatus::Failed,
                'error_message' => $exception?->getMessage() ?? 'Webhook processing failed after maximum retries.',
            ]);
        }

        Log::critical('Stripe webhook dead-lettered after maximum retries.', [
            'webhook_event_id' => $this->webhookEventId,
            'stripe_event_id' => $event?->stripe_event_id,
            'type' => $event?->type,
            'error' => $exception?->getMessage(),
        ]);
    }
}
