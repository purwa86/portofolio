<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasTransactionRules;
use App\Models\Stock;
use App\Models\Transaction;
use App\Services\CashMutationService;
use App\Services\TransactionFifoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTransactionRequest extends FormRequest
{
    use HasTransactionRules;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return $this->baseTransactionRules();
    }

    public function attributes(): array
    {
        return $this->transactionAttributes();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'harga' => preg_replace('/[^0-9.]/', '', (string) $this->input('harga')),
            'fee' => $this->filled('fee')
                ? preg_replace('/[^0-9.]/', '', (string) $this->input('fee'))
                : 0,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('aksi') === 'SELL') {
                $this->validateSufficientLot($validator);
            }

            if ($this->input('aksi') === 'BUY') {
                $this->validateSufficientSaldo($validator);
            }
        });
    }

    private function validateSufficientLot(Validator $validator): void
    {
        $fifoService = app(TransactionFifoService::class);
        $transaction = $this->route('transaction');

        $sufficient = $fifoService->hasSufficientLot(
            (int) $this->input('stock_id'),
            (string) $this->input('lot'),
            $transaction->id
        );

        if (! $sufficient) {
            $validator->errors()->add(
                'lot',
                'Lot yang dijual melebihi jumlah lot yang saat ini dimiliki.'
            );
        }
    }

    private function validateSufficientSaldo(Validator $validator): void
    {
        $stockId = $this->input('stock_id');
        $stock = $stockId ? Stock::find($stockId) : null;

        if (! $stock) {
            return;
        }

        $multiplier = (string) $stock->kategori->lembarPerLot();
        $lot = (string) $this->input('lot');
        $harga = (string) $this->input('harga');
        $fee = (string) ($this->input('fee') ?: 0);

        $nilai = bcmul(bcmul($lot, $harga, 10), $multiplier, 2);
        $total = bcadd($nilai, $fee, 2);

        $transaction = $this->route('transaction');
        $cashMutationService = app(CashMutationService::class);
        $excludeMutationId = $cashMutationService->findLinkedMutationId(Transaction::class, $transaction->id);

        if (! $cashMutationService->hasSufficientSaldo(auth()->user(), $total, $excludeMutationId)) {
            $validator->errors()->add(
                'harga',
                'Saldo kas tidak mencukupi untuk pembelian ini.'
            );
        }
    }
}