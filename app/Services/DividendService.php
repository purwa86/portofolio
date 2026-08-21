<?php

namespace App\Services;

use App\Enums\CashMutationType;
use App\Models\Dividend;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;

class DividendService
{
    public function __construct(
        private readonly CashMutationService $cashMutationService,
    ) {
    }

    public function recordDividend(array $data): Dividend
    {
        return DB::transaction(function () use ($data) {
            $userId = $data['user_id'] ?? null;
            unset($data['user_id']);

            $stock = Stock::findOrFail($data['stock_id']);
            $data['total_diterima'] = $this->calculateTotalDiterima(
                $stock,
                (string) $data['dps'],
                (string) $data['lot']
            );

            $dividend = new Dividend($data);

            if ($userId !== null) {
                $dividend->forceFill(['user_id' => $userId]);
            }

            $dividend->save();

            if ($dividend->user_id !== null) {
                $this->cashMutationService->recordLinkedMutation(
                    $dividend->user_id,
                    $dividend->tanggal->format('Y-m-d'),
                    CashMutationType::DEPOSIT,
                    (string) $dividend->total_diterima,
                    Dividend::class,
                    $dividend->id,
                    "Dividen {$stock->ticker}",
                );
            }

            return $dividend;
        });
    }

    public function updateDividend(Dividend $dividend, array $data): Dividend
    {
        return DB::transaction(function () use ($dividend, $data) {
            $stockId = $data['stock_id'] ?? $dividend->stock_id;
            $stock = Stock::findOrFail($stockId);

            $dps = (string) ($data['dps'] ?? $dividend->dps);
            $lot = (string) ($data['lot'] ?? $dividend->lot);

            $data['total_diterima'] = $this->calculateTotalDiterima($stock, $dps, $lot);

            $dividend->update($data);

            if ($dividend->user_id !== null) {
                $this->cashMutationService->updateLinkedMutation(
                    Dividend::class,
                    $dividend->id,
                    $dividend->tanggal->format('Y-m-d'),
                    CashMutationType::DEPOSIT,
                    (string) $dividend->total_diterima,
                );
            }

            return $dividend->refresh();
        });
    }

    public function deleteDividend(Dividend $dividend): void
    {
        DB::transaction(function () use ($dividend) {
            $dividendId = $dividend->id;

            $dividend->delete();

            $this->cashMutationService->deleteLinkedMutation(Dividend::class, $dividendId);
        });
    }

    private function calculateTotalDiterima(Stock $stock, string $dps, string $lot): string
    {
        $multiplier = (string) $stock->kategori->lembarPerLot();

        return bcmul(bcmul($dps, $lot, 10), $multiplier, 2);
    }
}