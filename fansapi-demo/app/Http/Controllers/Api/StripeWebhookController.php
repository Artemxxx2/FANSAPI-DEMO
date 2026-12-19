<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StripeService;
use App\Utils\Stripe\StripeWebhookSignature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    private const SIGNATURE_HEADER = 'Stripe-Signature';

    private const PAYLOAD_ID_KEY = 'id';

    private const PAYLOAD_TYPE_KEY = 'type';

    private const RESULT_DUPLICATE_KEY = 'duplicate';

    private const RESULT_EVENT_KEY = 'event';

    private const RESULT_FAILED_KEY = 'failed';

    public function __construct(
        private readonly StripeService $stripeService,
    ) {}

    /**
     * Handle incoming Stripe webhook requests.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $webhookSecret = config('services.stripe.webhook_secret');

        if (! is_string($webhookSecret) || $webhookSecret === '') {
            Log::error('Stripe webhook rejected: STRIPE_WEBHOOK_SECRET is not configured.');

            return response()->json([
                'message' => 'Stripe webhook secret is not configured.',
            ], 500);
        }

        $rawPayload = $request->getContent();
        $signatureHeader = $request->header(self::SIGNATURE_HEADER);

        if (! StripeWebhookSignature::verify($rawPayload, $signatureHeader, $webhookSecret)) {
            Log::warning('Stripe webhook rejected: invalid signature.');

            return response()->json([
                'message' => 'Invalid Stripe signature.',
            ], 400);
        }

        $payload = json_decode($rawPayload, true);

        if (! is_array($payload)) {
            return response()->json([
                'message' => 'Invalid JSON payload.',
            ], 400);
        }

        $stripeEventId = $payload[self::PAYLOAD_ID_KEY] ?? null;
        $eventType = $payload[self::PAYLOAD_TYPE_KEY] ?? null;

        if (! is_string($stripeEventId) || $stripeEventId === '' || ! is_string($eventType) || $eventType === '') {
            return response()->json([
                'message' => 'Missing required Stripe event fields (id, type).',
            ], 422);
        }

        $result = $this->stripeService->processWebhookPayload($payload, $signatureHeader);
        $isDuplicate = $result[self::RESULT_DUPLICATE_KEY];
        $event = $result[self::RESULT_EVENT_KEY];
        $failed = $result[self::RESULT_FAILED_KEY];

        if ($failed) {
            return response()->json([
                'status' => 'error',
                'event_id' => $event->stripe_event_id,
            ], 500);
        }

        return response()->json([
            'status' => 'ok',
            self::RESULT_DUPLICATE_KEY => $isDuplicate,
            'event_id' => $event->stripe_event_id,
        ]);
    }
}
