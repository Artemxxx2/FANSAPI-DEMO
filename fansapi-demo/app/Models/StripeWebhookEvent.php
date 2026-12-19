<?php

namespace App\Models;

use App\Enums\StripeWebhookEventStatus;
use Illuminate\Database\Eloquent\Model;

class StripeWebhookEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'stripe_event_id',
        'type',
        'api_version',
        'status',
        'livemode',
        'payload',
        'signature',
        'error_message',
        'processed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StripeWebhookEventStatus::class,
            'livemode' => 'boolean',
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
