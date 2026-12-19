<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StripePayment;
use App\Models\StripeWebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class StripeWebhookController extends Controller
{
    /**
     * Handle incoming Stripe webhook requests.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signatureHeader = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        if (is_string($webhookSecret) && $webhookSecret !== '') {
            if (! $this->hasValidSignature($rawPayload, $signatureHeader, $webhookSecret)) {
                Log::warning('Stripe webhook rejected: invalid signature.');

                return response()->json([
                    'message' => 'Invalid Stripe signature.',
                ], 400);
            }
        }

        $payload = json_decode($rawPayload, true);

        if (! is_array($payload)) {
            return response()->json([
                'message' => 'Invalid JSON payload.',
            ], 400);
        }

        $stripeEventId = $payload['id'] ?? null;
        $eventType = $payload['type'] ?? null;

        if (! is_string($stripeEventId) || $stripeEventId === '' || ! is_string($eventType) || $eventType === '') {
            return response()->json([
                'message' => 'Missing required Stripe event fields (id, type).',
            ], 422);
        }

        $event = StripeWebhookEvent::firstOrCreate(
            ['stripe_event_id' => $stripeEventId],
            [
                'type' => $eventType,
                'api_version' => isset($payload['api_version']) && is_string($payload['api_version'])
                    ? $payload['api_version']
                    : null,
                'status' => 'received',
                'livemode' => (bool) ($payload['livemode'] ?? false),
                'payload' => $payload,
                'signature' => $signatureHeader,
            ],
        );

        if (! $event->wasRecentlyCreated) {
            return response()->json([
                'status' => 'ok',
                'duplicate' => true,
                'event_id' => $event->stripe_event_id,
            ]);
        }

        Log::info('Stripe webhook received.', [
            'stripe_event_id' => $event->stripe_event_id,
            'type' => $event->type,
        ]);

        try {
            $this->syncPaymentFromWebhook($event->type, $payload);

            $event->update([
                'status' => 'processed',
                'processed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $event->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Stripe webhook processing failed.', [
                'stripe_event_id' => $event->stripe_event_id,
                'type' => $event->type,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'duplicate' => false,
            'event_id' => $event->stripe_event_id,
        ]);
    }

    /**
     * Update local StripePayment records based on webhook event payload.
     *
     * @param  array<string, mixed>  $payload
     */
    private function syncPaymentFromWebhook(string $type, array $payload): void
    {
        $object = $payload['data']['object'] ?? null;

        if (! is_array($object)) {
            return;
        }

        if ($type === 'checkout.session.completed') {
            $sessionId = $object['id'] ?? null;
            if (! is_string($sessionId)) {
                return;
            }

            $payment = StripePayment::where('stripe_session_id', $sessionId)->first();
            if (! $payment) {
                return;
            }

            $paymentIntentId = $object['payment_intent'] ?? null;
            $customerEmail = $object['customer_details']['email'] ?? null;
            $isPaid = ($object['payment_status'] ?? null) === 'paid';

            $payment->update([
                'status' => $isPaid ? 'succeeded' : $payment->status,
                'stripe_payment_intent_id' => is_string($paymentIntentId)
                    ? $paymentIntentId
                    : $payment->stripe_payment_intent_id,
                'customer_email' => is_string($customerEmail)
                    ? $customerEmail
                    : $payment->customer_email,
                'paid_at' => $isPaid ? ($payment->paid_at ?? now()) : $payment->paid_at,
            ]);
        } elseif ($type === 'checkout.session.expired') {
            $sessionId = $object['id'] ?? null;
            if (is_string($sessionId)) {
                StripePayment::where('stripe_session_id', $sessionId)
                    ->where('status', 'pending')
                    ->update(['status' => 'expired']);
            }
        } elseif ($type === 'payment_intent.succeeded') {
            $paymentIntentId = $object['id'] ?? null;
            if (is_string($paymentIntentId)) {
                StripePayment::where('stripe_payment_intent_id', $paymentIntentId)
                    ->update([
                        'status' => 'succeeded',
                        'paid_at' => now(),
                    ]);
            }
        } elseif ($type === 'payment_intent.payment_failed') {
            $paymentIntentId = $object['id'] ?? null;
            if (is_string($paymentIntentId)) {
                StripePayment::where('stripe_payment_intent_id', $paymentIntentId)
                    ->update(['status' => 'failed']);
            }
        }
    }

    /**
     * Verify Stripe webhook signature (v1 scheme) without external SDK.
     */
    private function hasValidSignature(string $payload, ?string $signatureHeader, string $secret, int $tolerance = 300): bool
    {
        if (! is_string($signatureHeader) || $signatureHeader === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }

            if ($pair[0] === 't') {
                $timestamp = $pair[1];
            } elseif ($pair[0] === 'v1') {
                $signatures[] = $pair[1];
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || $signatures === []) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }
}
