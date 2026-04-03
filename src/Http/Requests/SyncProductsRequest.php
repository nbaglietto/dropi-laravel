<?php

namespace Dropi\Laravel\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    
    public function rules(): array
    {
        return [
            'category' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'force' => 'nullable|boolean',
        ];
    }
}