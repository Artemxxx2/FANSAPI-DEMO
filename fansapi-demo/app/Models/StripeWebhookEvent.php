<?php

namespace App\Models;

use App\Enums\StripeWebhookEventStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $stripe_event_id
 * @property string $type
 * @property string|null $api_version
 * @property StripeWebhookEventStatus $status
 * @property bool $livemode
 * @property array<string, mixed> $payload
 * @property string|null $signature
 * @property string|null $error_message
 * @property CarbonInterface|null $processed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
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
