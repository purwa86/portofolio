<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasCashMutationRules;
use App\Services\CashMutationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCashMutationRequest extends FormRequest
{
    use HasCashMutationRules;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return $this->baseCashMutationRules();
    }

    public function attributes(): array
    {
        return $this->cashMutationAttributes();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'jumlah' => preg_replace('/[^0-9.]/', '', (string) $this->input('jumlah')),
        ]);
    }

    /**
     * Validasi saldo kas cukup sebelum WITHDRAW disetujui (PRD Bab 5.7).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('tipe') !== 'WITHDRAW') {
                return;
            }

            $service = app(CashMutationService::class);

            $sufficient = $service->hasSufficientSaldo(
                auth()->user(),
                (string) $this->input('jumlah')
            );

            if (! $sufficient) {
                $validator->errors()->add(
                    'jumlah',
                    'Saldo kas tidak mencukupi untuk penarikan sejumlah ini.'
                );
            }
        });
    }
}