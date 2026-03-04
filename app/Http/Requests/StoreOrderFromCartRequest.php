<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderFromCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth:sanctum
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:cash,stripe'],
            'shipping' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}