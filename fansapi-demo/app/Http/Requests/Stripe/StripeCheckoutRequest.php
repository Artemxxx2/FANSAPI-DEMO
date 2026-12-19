<?php

namespace App\Http\Requests\Stripe;

use Illuminate\Foundation\Http\FormRequest;

class StripeCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'currency' => ['required', 'string', 'in:EUR,USD,UAH'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.5', 'max:999999.99'],
        ];
    }
}
