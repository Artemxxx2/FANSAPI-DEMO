<?php

namespace App\Http\Controllers;

use App\Models\StripePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\StripeClient;
use Throwable;

class StripePaymentController extends Controller
{
    /**
     * Render the Stripe payment page and sync receipt if returning from Checkout.
     */
    public function show(Request $request): Response
    {
        $status = $request->query('status');
        $sessionId = $request->query('session_id');
        $receipt = null;

        if ($status === 'success' && is_string($sessionId) && $sessionId !== '') {
            $payment = StripePayment::where('stripe_session_id', $sessionId)->first();

            if ($payment) {
                if ($payment->status === 'pending') {
                    $this->syncPaymentFromStripe($payment);
                }

                $receipt = $payment->fresh()->toReceiptArray();
            }
        }

        return Inertia::render('stripe', [
            'receipt' => $receipt,
            'cancelled' => $status === 'cancelled',
        ]);
    }

    /**
     * Create a Stripe Checkout Session and store a pending payment record.
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'currency' => ['required', 'string', 'in:EUR,USD,UAH'],
            'amount' => ['required', 'numeric', 'min:0.5', 'max:999999.99'],
        ]);

        $secret = config('services.stripe.secret');

        if (! is_string($secret) || $secret === '') {
            return response()->json([
                'message' => 'Stripe secret key is not configured.',
            ], 500);
        }

        $currency = strtoupper($validated['currency']);
        $amount = round((float) $validated['amount'], 2);
        $amountMinor = (int) round($amount * 100);

        $stripe = new StripeClient($secret);

        try {
            $session = $stripe->checkout->sessions->create([
                'mode' => 'payment',
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => strtolower($currency),
                            'unit_amount' => $amountMinor,
                            'product_data' => [
                                'name' => 'FansAPI Demo Payment',
                            ],
                        ],
                        'quantity' => 1,
                    ],
                ],
                'success_url' => route('stripe', ['status' => 'success']).'&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('stripe', ['status' => 'cancelled']),
            ]);
        } catch (Throwable $e) {
            Log::error('Stripe Checkout session creation failed.', [
                'error' => $e->getMessage(),
                'currency' => $currency,
                'amount_minor' => $amountMinor,
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        $payment = StripePayment::create([
            'stripe_session_id' => $session->id,
            'stripe_payment_intent_id' => is_string($session->payment_intent) ? $session->payment_intent : null,
            'currency' => $currency,
            'amount' => $amount,
            'amount_minor' => $amountMinor,
            'status' => 'pending',
            'checkout_url' => $session->url,
            'metadata' => [
                'source' => 'stripe_checkout',
            ],
        ]);

        return response()->json([
            'payment_id' => $payment->id,
            'session_id' => $session->id,
            'checkout_url' => $session->url,
        ]);
    }

    /**
     * Refresh a pending payment status directly from Stripe API when returning from Checkout.
     */
    private function syncPaymentFromStripe(StripePayment $payment): void
    {
        $secret = config('services.stripe.secret');

        if (! is_string($secret) || $secret === '') {
            return;
        }

        try {
            $stripe = new StripeClient($secret);
            $session = $stripe->checkout->sessions->retrieve($payment->stripe_session_id, []);

            $isPaid = $session->payment_status === 'paid';

            $payment->update([
                'status' => $isPaid ? 'succeeded' : ($session->status ?? $payment->status),
                'stripe_payment_intent_id' => is_string($session->payment_intent)
                    ? $session->payment_intent
                    : $payment->stripe_payment_intent_id,
                'customer_email' => $session->customer_details->email ?? $payment->customer_email,
                'paid_at' => $isPaid ? ($payment->paid_at ?? now()) : $payment->paid_at,
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to sync Stripe session on return.', [
                'session_id' => $payment->stripe_session_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
