<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'ticker' => ['required', 'string', 'max:20', 'unique:stocks,ticker'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:SAHAM,LOGAM_MULIA,CRYPTO'],
            'sektor' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'ticker' => 'kode ticker',
            'nama' => 'nama saham/aset',
            'kategori' => 'kategori',
            'sektor' => 'sektor',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ticker' => strtoupper(trim((string) $this->input('ticker'))),
        ]);
    }
}