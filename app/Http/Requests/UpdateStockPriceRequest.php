<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'harga' => ['required', 'numeric', 'gt:0'],
            'is_locked_manual' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'harga' => 'harga',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'harga' => preg_replace('/[^0-9.]/', '', (string) $this->input('harga')),
            'is_locked_manual' => $this->boolean('is_locked_manual'),
        ]);
    }
}