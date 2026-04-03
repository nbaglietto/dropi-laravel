<?php

namespace Dropi\Laravel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    
    public function rules(): array
    {
        return [
            'customer.first_name' => 'required|string|max:100',
            'customer.last_name' => 'required|string|max:100',
            'customer.email' => 'required|email',
            'customer.phone' => 'nullable|string|max:20',
            'shipping.address_1' => 'required|string|max:255',
            'shipping.address_2' => 'nullable|string|max:255',
            'shipping.city' => 'required|string|max:100',
            'shipping.state' => 'required|string|max:100',
            'shipping.postcode' => 'required|string|max:20',
            'shipping.country' => 'nullable|string|max:2',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:dropi_products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.variation' => 'nullable|array',
            'payment_method' => 'required|string|in:mercadopago,cod,bank_transfer',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}