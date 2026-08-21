<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasCashMutationRules;
use App\Services\CashMutationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCashMutationRequest extends FormRequest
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('tipe') !== 'WITHDRAW') {
                return;
            }

            $service = app(CashMutationService::class);
            $mutation = $this->route('cash_mutation');

            $sufficient = $service->hasSufficientSaldo(
                auth()->user(),
                (string) $this->input('jumlah'),
                $mutation->id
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