<?php

namespace App\DTO\Stripe;

use InvalidArgumentException;

final readonly class StripeCheckoutSessionData
{
    private const DEFAULT_PRODUCT_NAME = 'FansAPI Demo Payment';

    public function __construct(
        public string $currency,
        public string $amount,
        public int $amountMinor,
        public string $productName,
        public string $successUrl,
        public string $cancelUrl,
    ) {}

    public static function fromInput(
        string $currency,
        string $amount,
        string $productName = self::DEFAULT_PRODUCT_NAME,
    ): self {
        $trimmed = trim($amount);

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $trimmed)) {
            throw new InvalidArgumentException("Invalid monetary amount format: [{$amount}].");
        }

        /** @var numeric-string $trimmed */
        $amountMinor = (int) bcmul($trimmed, '100', 0);
        $formattedAmount = bcdiv((string) $amountMinor, '100', 2);

        return new self(
            currency: strtoupper($currency),
            amount: $formattedAmount,
            amountMinor: $amountMinor,
            productName: $productName,
            successUrl: route('stripe', ['status' => 'success']).'&session_id={CHECKOUT_SESSION_ID}',
            cancelUrl: route('stripe', ['status' => 'cancelled']),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toStripePayload(): array
    {
        return [
            'mode' => 'payment',
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => strtolower($this->currency),
                        'unit_amount' => $this->amountMinor,
                        'product_data' => [
                            'name' => $this->productName,
                        ],
                    ],
                    'quantity' => 1,
                ],
            ],
            'success_url' => $this->successUrl,
            'cancel_url' => $this->cancelUrl,
        ];
    }
}
