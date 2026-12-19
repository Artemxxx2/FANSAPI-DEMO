<?php

namespace App\Models;

use App\Enums\StripePaymentStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $stripe_session_id
 * @property string|null $stripe_payment_intent_id
 * @property string $currency
 * @property string $amount
 * @property int $amount_minor
 * @property StripePaymentStatus $status
 * @property string|null $customer_email
 * @property string|null $checkout_url
 * @property array<string, mixed>|null $metadata
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read string $symbol
 */
class StripePayment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'stripe_session_id',
        'stripe_payment_intent_id',
        'currency',
        'amount',
        'amount_minor',
        'status',
        'customer_email',
        'checkout_url',
        'metadata',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_minor' => 'integer',
            'status' => StripePaymentStatus::class,
            'metadata' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function getSymbolAttribute(): string
    {
        return match (strtoupper($this->currency)) {
            'USD' => '$',
            'UAH' => '₴',
            default => '€',
        };
    }

    /**
     * Format payment data for the Inertia receipt card.
     *
     * @return array<string, mixed>
     */
    public function toReceiptArray(): array
    {
        $symbol = $this->symbol;

        return [
            'id' => $this->stripe_payment_intent_id ?: $this->stripe_session_id,
            'sessionId' => $this->stripe_session_id,
            'currency' => strtoupper($this->currency),
            'symbol' => $symbol,
            'formattedAmount' => $symbol.number_format((float) $this->amount, 2, '.', ''),
            'minorUnits' => $this->amount_minor,
            'status' => $this->status->value,
            'customerEmail' => $this->customer_email,
        ];
    }
}
