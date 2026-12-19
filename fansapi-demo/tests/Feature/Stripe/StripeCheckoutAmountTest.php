<?php

use App\DTO\Stripe\StripeCheckoutSessionData;
use Tests\TestCase;

uses(TestCase::class);

it('converts decimal amount strings to exact minor units', function () {
    $data = StripeCheckoutSessionData::fromInput('eur', '10.50');

    expect($data->currency)->toBe('EUR');
    expect($data->amount)->toBe('10.50');
    expect($data->amountMinor)->toBe(1050);
});

it('rejects scientific notation and invalid monetary formats', function (string $invalidAmount) {
    StripeCheckoutSessionData::fromInput('EUR', $invalidAmount);
})->with([
    '1e3',
    '10.555',
    'abc',
    '-5.00',
    '',
])->throws(InvalidArgumentException::class);
