<?php

namespace App\Http\Controllers;

use App\Enums\StripePaymentStatus;
use App\Http\Requests\Stripe\StripeCheckoutRequest;
use App\Services\StripeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class StripePaymentController extends Controller
{
    public function __construct(
        private readonly StripeService $stripeService,
    ) {}

    /**
     * Render the Stripe payment page and sync receipt if returning from Checkout.
     */
    public function show(Request $request): Response
    {
        $status = $request->query('status');
        $sessionId = $request->query('session_id');

        return Inertia::render('stripe', [
            'receipt' => $this->resolveReceipt($status, $sessionId),
            'cancelled' => $status === 'cancelled',
        ]);
    }

    /**
     * Resolve payment receipt array on return from Stripe Checkout.
     *
     * @return array<string, mixed>|null
     */
    private function resolveReceipt(mixed $status, mixed $sessionId): ?array
    {
        if ($status !== 'success' || ! is_string($sessionId) || $sessionId === '') {
            return null;
        }

        $payment = $this->stripeService->findPaymentBySessionId($sessionId);

        if (! $payment) {
            return null;
        }

        if ($payment->status === StripePaymentStatus::Pending) {
            $payment = $this->stripeService->syncPaymentFromStripe($payment);
        }

        return $payment->toReceiptArray();
    }

    /**
     * Create a Stripe Checkout Session and store a pending payment record.
     */
    public function checkout(StripeCheckoutRequest $request): JsonResponse
    {
        try {
            $payment = $this->stripeService->createCheckoutSession(
                $request->string('currency')->toString(),
                $request->string('amount')->toString(),
            );
        } catch (Throwable $e) {
            Log::error('Stripe Checkout session creation failed.', [
                'error' => $e->getMessage(),
                'currency' => $request->string('currency')->toString(),
                'amount' => $request->string('amount')->toString(),
            ]);

            return response()->json([
                'message' => 'Unable to create checkout session. Please try again later.',
            ], 502);
        }

        return response()->json([
            'payment_id' => $payment->id,
            'session_id' => $payment->stripe_session_id,
            'checkout_url' => $payment->checkout_url,
        ]);
    }
}
