<?php

namespace App\Jobs;

use App\Services\StripeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReconcileStripePaymentsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $olderThanMinutes = 10,
        public readonly int $limit = 100,
    ) {}

    public function handle(StripeService $stripeService): void
    {
        $stripeService->reconcilePendingPayments($this->olderThanMinutes, $this->limit);
    }
}
