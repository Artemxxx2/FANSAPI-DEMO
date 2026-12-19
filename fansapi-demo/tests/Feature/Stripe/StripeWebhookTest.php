<?php

use App\Enums\StripePaymentStatus;
use App\Enums\StripeWebhookEventStatus;
use App\Models\StripePayment;
use App\Models\StripeWebhookEvent;
use App\Services\StripeWebhookEventDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

it('stores a valid webhook event and marks duplicate deliveries', function () {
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

    expect(StripeWebhookEvent::count())->toBe(1);
    expect(StripeWebhookEvent::first()->status)->toBe(StripeWebhookEventStatus::Processed);
});

it('returns 500 when processing fails and retries failed events on redelivery', function () {
    $secret = 'whsec_test_secret';
    config()->set('services.stripe.webhook_secret', $secret);

    $mockDispatcher = Mockery::mock(StripeWebhookEventDispatcher::class);
    $mockDispatcher->shouldReceive('dispatch')->once()->andThrow(new RuntimeException('Temporary failure'));
    $mockDispatcher->shouldReceive('dispatch')->once()->andReturnNull();
    $this->app->instance(StripeWebhookEventDispatcher::class, $mockDispatcher);

    $payload = json_encode([
        'id' => 'evt_retry_1',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => ['id' => 'pi_retry_1']],
    ]);

    $sig = signStripePayload($payload, $secret);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $sig,
    ], $payload)
        ->assertStatus(500);

    expect(StripeWebhookEvent::first()->status)->toBe(StripeWebhookEventStatus::Failed);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $sig,
    ], $payload)
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'duplicate' => false,
            'event_id' => 'evt_retry_1',
        ]);

    expect(StripeWebhookEvent::first()->status)->toBe(StripeWebhookEventStatus::Processed);
});

it('does not overwrite a refunded payment with a late payment_intent.succeeded event', function () {
    $secret = 'whsec_test_secret';
    config()->set('services.stripe.webhook_secret', $secret);

    $payment = StripePayment::create([
        'stripe_session_id' => 'cs_refunded_1',
        'stripe_payment_intent_id' => 'pi_refunded_1',
        'currency' => 'EUR',
        'amount' => 25.00,
        'amount_minor' => 2500,
        'status' => StripePaymentStatus::Refunded,
    ]);

    $payload = json_encode([
        'id' => 'evt_late_succeeded',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => ['id' => 'pi_refunded_1']],
    ]);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => signStripePayload($payload, $secret),
    ], $payload)->assertOk();

    expect($payment->fresh()->status)->toBe(StripePaymentStatus::Refunded);
});

it('marks a payment as refunded on charge.refunded webhook', function () {
    $secret = 'whsec_test_secret';
    config()->set('services.stripe.webhook_secret', $secret);

    $payment = StripePayment::create([
        'stripe_session_id' => 'cs_to_refund',
        'stripe_payment_intent_id' => 'pi_to_refund',
        'currency' => 'USD',
        'amount' => 50.00,
        'amount_minor' => 5000,
        'status' => StripePaymentStatus::Succeeded,
        'paid_at' => now(),
    ]);

    $payload = json_encode([
        'id' => 'evt_charge_refunded',
        'type' => 'charge.refunded',
        'data' => ['object' => ['id' => 'ch_123', 'payment_intent' => 'pi_to_refund']],
    ]);

    $this->call('POST', '/api/stripe/webhook', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => signStripePayload($payload, $secret),
    ], $payload)->assertOk();

    expect($payment->fresh()->status)->toBe(StripePaymentStatus::Refunded);
});
