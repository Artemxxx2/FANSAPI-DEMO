<?php

namespace App\Enums;

enum StripeSessionPaymentStatus: string
{
    case Paid = 'paid';
    case Unpaid = 'unpaid';
    case NoPaymentRequired = 'no_payment_required';
}
