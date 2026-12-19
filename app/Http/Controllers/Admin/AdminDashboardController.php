<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StripePayment;
use App\Models\StripeWebhookEvent;
use App\Services\StripeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly StripeService $stripeService,
    ) {}

    public function index(): Response
    {
        $payments = $this->stripeService->getLatestPayments()
            ->map(fn (StripePayment $payment) => [
                ...$payment->toReceiptArray(),
                'rawId' => $payment->id,
                'amount' => bcdiv((string) $payment->amount_minor, '100', 2),
                'createdAt' => $payment->created_at?->toDateTimeString(),
                'paidAt' => $payment->paid_at?->toDateTimeString(),
            ]);

        $webhookEvents = $this->stripeService->getLatestWebhookEvents()
            ->map(fn ($event) => [
                'id' => $event->id,
                'stripeEventId' => $event->stripe_event_id,
                'type' => $event->type,
                'status' => $event->status->value,
                'livemode' => $event->livemode,
                'errorMessage' => $event->error_message,
                'processedAt' => $event->processed_at?->toDateTimeString(),
                'createdAt' => $event->created_at?->toDateTimeString(),
                'payload' => $event->payload,
            ]);

        $admin = Auth::guard('admin')->user();

        return Inertia::render('admin/dashboard', [
            'admin' => [
                'name' => $admin?->name,
                'email' => $admin?->email,
                'hasTwoFactor' => $admin?->two_factor_confirmed_at !== null,
            ],
            'payments' => $payments,
            'webhookEvents' => $webhookEvents,
        ]);
    }

    public function refund(StripePayment $payment): RedirectResponse
    {
        try {
            $this->stripeService->refundPayment($payment);

            return back()->with('success', 'Payment refunded successfully.');
        } catch (Throwable $e) {
            Log::error('Admin refund failed.', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', $e->getMessage());
        }
    }

    public function retryWebhook(StripeWebhookEvent $event): RedirectResponse
    {
        try {
            $this->stripeService->retryWebhookEvent($event);

            return back()->with('success', 'Webhook event re-queued for processing.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
