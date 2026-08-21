<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'icon' => ['nullable', 'string', 'max:10'],
            'target_rp' => ['required', 'numeric', 'gt:0'],
            'deadline' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama goal',
            'target_rp' => 'target',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'target_rp' => preg_replace('/[^0-9.]/', '', (string) $this->input('target_rp')),
        ]);
    }
}