<?php

namespace App\Http\Requests\Concerns;

trait HasCashMutationRules
{
    protected function baseCashMutationRules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'tipe' => ['required', 'in:DEPOSIT,WITHDRAW'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function cashMutationAttributes(): array
    {
        return [
            'tanggal' => 'tanggal mutasi',
            'tipe' => 'tipe mutasi (setor/tarik)',
            'jumlah' => 'jumlah',
        ];
    }
}