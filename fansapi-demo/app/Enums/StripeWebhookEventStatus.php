<?php

namespace App\Enums;

enum StripeWebhookEventStatus: string
{
    case Received = 'received';
    case Processed = 'processed';
    case Failed = 'failed';
}
