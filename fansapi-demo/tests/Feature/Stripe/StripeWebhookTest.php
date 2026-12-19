<?php

use App\Enums\StripePaymentStatus;
use App\Enums\StripeWebhookEventStatus;
use App\Jobs\ProcessStripeWebhookJob;
use App\Models\StripePayment;
use App\Models\StripeWebhookEvent;
use App\Services\StripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function signStripePayload(string $payload, string $secret, ?int $timestamp = null): string
{
    $ts = $timestamp ?? time();
    $sig = hash_hmac('sha256', $ts.'.'.$payload, $secret);

    return "t={$ts},v1={$sig}";
}

it('fails closed when STRIPE_WEBHOOK_SECRET is missing', function () {
    config()->set('services.stripe.webhook_secret', null);

    $payload = json_encode(['id' => 'evt_missing_secret', 'type' => 'ping']);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
    ], $payload)
        ->assertStatus(500);
});

it('rejects requests with an invalid signature', function () {
    config()->set('services.stripe.webhook_secret', 'whsec_test_secret');

    $payload = json_encode(['id' => 'evt_bad_sig', 'type' => 'ping']);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => 't='.time().',v1=invalid',
    ], $payload)
        ->assertStatus(400);

    expect(StripeWebhookEvent::count())->toBe(0);
});

it('queues a valid webhook event and ignores duplicate deliveries', function () {
    Queue::fake();
    $secret = 'whsec_test_secret';
    config()->set('services.stripe.webhook_secret', $secret);

    $payload = json_encode([
        'id' => 'evt_valid_1',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => ['id' => 'pi_test_1']],
    ]);

    $sig = signStripePayload($payload, $secret);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $sig,
    ], $payload)
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'duplicate' => false,
            'event_id' => 'evt_valid_1',
        ]);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $sig,
    ], $payload)
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'duplicate' => true,
            'event_id' => 'evt_valid_1',
        ]);

    Queue::assertPushed(ProcessStripeWebhookJob::class, 1);
    expect(StripeWebhookEvent::count())->toBe(1);
    expect(StripeWebhookEvent::first()->status)->toBe(StripeWebhookEventStatus::Received);
});

it('re-queues a previously failed webhook event on redelivery', function () {
    Queue::fake();
    $secret = 'whsec_test_secret';
    config()->set('services.stripe.webhook_secret', $secret);

    StripeWebhookEvent::create([
        'stripe_event_id' => 'evt_retry_1',
        'type' => 'payment_intent.succeeded',
        'status' => StripeWebhookEventStatus::Failed,
        'livemode' => false,
        'payload' => ['id' => 'evt_retry_1', 'type' => 'payment_intent.succeeded'],
        'error_message' => 'Previous timeout',
    ]);

    $payload = json_encode([
        'id' => 'evt_retry_1',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => ['id' => 'pi_retry_1']],
    ]);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => signStripePayload($payload, $secret),
    ], $payload)
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'duplicate' => false,
            'event_id' => 'evt_retry_1',
        ]);

    Queue::assertPushed(ProcessStripeWebhookJob::class, 1);
    expect(StripeWebhookEvent::first()->status)->toBe(StripeWebhookEventStatus::Received);
});

it('uses exponential backoff with jitter and marks dead-letter on failure', function () {
    $event = StripeWebhookEvent::create([
        'stripe_event_id' => 'evt_dead_letter',
        'type' => 'payment_intent.succeeded',
        'status' => StripeWebhookEventStatus::Received,
        'livemode' => false,
        'payload' => ['id' => 'evt_dead_letter', 'type' => 'payment_intent.succeeded'],
    ]);

    $job = new ProcessStripeWebhookJob($event->id);
    $backoff = $job->backoff();

    expect($backoff)->toHaveCount(4);
    expect($backoff[0])->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(10);
    expect($backoff[3])->toBeGreaterThanOrEqual(135)->toBeLessThanOrEqual(270);

    $job->failed(new RuntimeException('Permanent error'));

    $fresh = $event->fresh();
    expect($fresh->status)->toBe(StripeWebhookEventStatus::Failed);
    expect($fresh->error_message)->toBe('Permanent error');
});

it('does not overwrite a refunded payment with a late payment_intent.succeeded event', function () {
    $payment = StripePayment::create([
        'stripe_session_id' => 'cs_refunded_1',
        'stripe_payment_intent_id' => 'pi_refunded_1',
        'currency' => 'EUR',
        'amount' => 25.00,
        'amount_minor' => 2500,
        'status' => StripePaymentStatus::Refunded,
    ]);

    $event = StripeWebhookEvent::create([
        'stripe_event_id' => 'evt_late_succeeded',
        'type' => 'payment_intent.succeeded',
        'status' => StripeWebhookEventStatus::Received,
        'livemode' => false,
        'payload' => [
            'id' => 'evt_late_succeeded',
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => ['id' => 'pi_refunded_1']],
        ],
    ]);

    (new ProcessStripeWebhookJob($event->id))->handle(app(StripeService::class));

    expect($payment->fresh()->status)->toBe(StripePaymentStatus::Refunded);
    expect($event->fresh()->status)->toBe(StripeWebhookEventStatus::Processed);
});

it('marks a payment as refunded on charge.refunded webhook job', function () {
    $payment = StripePayment::create([
        'stripe_session_id' => 'cs_to_refund',
        'stripe_payment_intent_id' => 'pi_to_refund',
        'currency' => 'USD',
        'amount' => 50.00,
        'amount_minor' => 5000,
        'status' => StripePaymentStatus::Succeeded,
        'paid_at' => now(),
    ]);

    $event = StripeWebhookEvent::create([
        'stripe_event_id' => 'evt_charge_refunded',
        'type' => 'charge.refunded',
        'status' => StripeWebhookEventStatus::Received,
        'livemode' => false,
        'payload' => [
            'id' => 'evt_charge_refunded',
            'type' => 'charge.refunded',
            'data' => ['object' => ['id' => 'ch_123', 'payment_intent' => 'pi_to_refund', 'refunded' => true]],
        ],
    ]);

    (new ProcessStripeWebhookJob($event->id))->handle(app(StripeService::class));

    expect($payment->fresh()->status)->toBe(StripePaymentStatus::Refunded);
    expect($event->fresh()->status)->toBe(StripeWebhookEventStatus::Processed);
});
