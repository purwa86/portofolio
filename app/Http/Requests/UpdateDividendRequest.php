<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDividendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'stock_id' => ['required', 'integer', 'exists:stocks,id'],
            'tanggal' => ['required', 'date'],
            'dps' => ['required', 'numeric', 'gt:0'],
            'lot' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'stock_id' => 'saham',
            'dps' => 'dividend per share (DPS)',
            'lot' => 'lot dimiliki',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dps' => preg_replace('/[^0-9.]/', '', (string) $this->input('dps')),
        ]);
    }
}