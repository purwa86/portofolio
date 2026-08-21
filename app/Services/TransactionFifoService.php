<?php

namespace App\Services;

use App\Enums\CashMutationType;
use App\Enums\TransactionAction;
use App\Exceptions\InsufficientLotException;
use App\Models\Portfolio;
use App\Models\Stock;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class TransactionFifoService
{
    private const CALC_SCALE = 10;

    public function __construct(
        private readonly CashMutationService $cashMutationService,
    ) {
    }

    public function recordTransaction(array $data): Transaction
    {
        return DB::transaction(function () use ($data) {
            $userId = $data['user_id'] ?? null;
            unset($data['user_id']);

            $transaction = new Transaction($data);

            if ($userId !== null) {
                $transaction->forceFill(['user_id' => $userId]);
            }

            $transaction->save();

            $this->recalculatePortfolio((int) $data['stock_id']);

            if ($transaction->user_id !== null) {
                $this->linkCashMutation($transaction);
            }

            return $transaction;
        });
    }

    public function updateTransaction(Transaction $transaction, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data) {
            $oldStockId = $transaction->stock_id;

            $transaction->update($data);

            $newStockId = (int) ($data['stock_id'] ?? $oldStockId);

            $this->recalculatePortfolio($newStockId);

            if ($oldStockId !== $newStockId) {
                $this->recalculatePortfolio($oldStockId);
            }

            if ($transaction->user_id !== null) {
                $this->cashMutationService->updateLinkedMutation(
                    Transaction::class,
                    $transaction->id,
                    $transaction->tanggal->format('Y-m-d'),
                    $this->cashMutationTypeFor($transaction->aksi),
                    (string) $transaction->total_termasuk_fee,
                );
            }

            return $transaction->refresh();
        });
    }

    public function deleteTransaction(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $stockId = $transaction->stock_id;
            $transactionId = $transaction->id;

            $transaction->delete();

            $this->recalculatePortfolio($stockId);

            $this->cashMutationService->deleteLinkedMutation(Transaction::class, $transactionId);
        });
    }

    public function recalculatePortfolio(int $stockId): Portfolio
    {
        $multiplier = (string) $this->lembarPerLot($stockId);

        $result = $this->replayHistory($stockId, $multiplier);

        $lotRounded = bcadd($result['lot'], '0', 4);
        $avgPriceRounded = bcadd($result['avg_price'], '0', 2);

        $totalInvested = bcmul(
            bcmul($lotRounded, $avgPriceRounded, self::CALC_SCALE),
            $multiplier,
            2
        );

        return Portfolio::updateOrCreate(
            ['stock_id' => $stockId],
            [
                'lot' => $lotRounded,
                'avg_price' => $avgPriceRounded,
                'total_invested' => $totalInvested,
            ]
        );
    }

    public function calculateRealizedGain(int $stockId): string
    {
        $multiplier = (string) $this->lembarPerLot($stockId);

        $result = $this->replayHistory($stockId, $multiplier);

        return bcadd($result['realized_gain'], '0', 2);
    }

    public function hasSufficientLot(int $stockId, string $lotToSell, ?int $excludeTransactionId = null): bool
    {
        $portfolio = Portfolio::where('stock_id', $stockId)->first();
        $currentLot = $portfolio ? (string) $portfolio->lot : '0';

        if ($excludeTransactionId !== null) {
            $oldTransaction = Transaction::find($excludeTransactionId);

            if ($oldTransaction && $oldTransaction->stock_id === $stockId
                && $oldTransaction->aksi === TransactionAction::SELL) {
                $currentLot = bcadd($currentLot, (string) $oldTransaction->lot, self::CALC_SCALE);
            }
        }

        return bccomp($lotToSell, $currentLot, self::CALC_SCALE) <= 0;
    }

    public function realizedGainForTransaction(Transaction $transaction): ?array
    {
        if ($transaction->aksi !== TransactionAction::SELL) {
            return null;
        }

        $multiplier = (string) $this->lembarPerLot($transaction->stock_id);

        $result = $this->replayHistory($transaction->stock_id, $multiplier, $transaction->id);

        return $result['target_snapshot'];
    }

    /**
     * Buat CashMutation otomatis untuk BUY/SELL yang baru dicatat
     * (temuan user: sebelumnya BUY/SELL tidak pernah menyentuh saldo kas).
     */
    private function linkCashMutation(Transaction $transaction): void
    {
        $stock = Stock::find($transaction->stock_id);
        $ticker = $stock?->ticker ?? 'N/A';

        $this->cashMutationService->recordLinkedMutation(
            $transaction->user_id,
            $transaction->tanggal->format('Y-m-d'),
            $this->cashMutationTypeFor($transaction->aksi),
            (string) $transaction->total_termasuk_fee,
            Transaction::class,
            $transaction->id,
            "{$transaction->aksi->value} {$ticker}",
        );
    }

    /**
     * BUY menarik uang dari kas (WITHDRAW), SELL memasukkan uang ke kas
     * (DEPOSIT) — kebalikan dari makna "beli/jual" saham itu sendiri.
     */
    private function cashMutationTypeFor(TransactionAction $aksi): CashMutationType
    {
        return $aksi === TransactionAction::BUY
            ? CashMutationType::WITHDRAW
            : CashMutationType::DEPOSIT;
    }

    private function lembarPerLot(int $stockId): int
    {
        $stock = Stock::find($stockId);

        return $stock?->kategori->lembarPerLot() ?? 1;
    }

    private function replayHistory(int $stockId, string $multiplier, ?int $targetTransactionId = null): array
    {
        $transactions = Transaction::where('stock_id', $stockId)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $lot = '0';
        $avgPrice = '0';
        $realizedGain = '0';
        $targetSnapshot = null;

        foreach ($transactions as $trx) {
            $trxLot = (string) $trx->lot;
            $trxHarga = (string) $trx->harga;

            $isTarget = $targetTransactionId !== null && $trx->id === $targetTransactionId;

            if ($trx->aksi === TransactionAction::BUY) {
                [$lot, $avgPrice] = $this->applyBuy($lot, $avgPrice, $trxLot, $trxHarga);

                continue;
            }

            if (bccomp($trxLot, $lot, self::CALC_SCALE) === 1) {
                throw new InsufficientLotException(
                    "Lot jual ({$trxLot}) melebihi lot yang dimiliki ({$lot}) ".
                    "untuk stock_id {$stockId} pada transaksi tanggal {$trx->tanggal->toDateString()}."
                );
            }

            $avgPriceBeforeThisSell = $avgPrice;

            $priceDiffPerLembar = bcsub($trxHarga, $avgPrice, self::CALC_SCALE);
            $gainPerTrx = bcmul(
                bcmul($priceDiffPerLembar, $trxLot, self::CALC_SCALE),
                $multiplier,
                self::CALC_SCALE
            );
            $realizedGain = bcadd($realizedGain, $gainPerTrx, self::CALC_SCALE);

            if ($isTarget) {
                $targetSnapshot = [
                    'avg_price_before' => bcadd($avgPriceBeforeThisSell, '0', 2),
                    'realized_gain' => bcadd($gainPerTrx, '0', 2),
                ];
            }

            $lot = bcsub($lot, $trxLot, self::CALC_SCALE);

            if (bccomp($lot, '0', self::CALC_SCALE) === 0) {
                $avgPrice = '0';
            }
        }

        return [
            'lot' => $lot,
            'avg_price' => $avgPrice,
            'realized_gain' => $realizedGain,
            'target_snapshot' => $targetSnapshot,
        ];
    }

    private function applyBuy(string $lot, string $avgPrice, string $trxLot, string $trxHarga): array
    {
        $oldValue = bcmul($lot, $avgPrice, self::CALC_SCALE);
        $newValue = bcmul($trxLot, $trxHarga, self::CALC_SCALE);
        $newLot = bcadd($lot, $trxLot, self::CALC_SCALE);

        $newAvgPrice = bccomp($newLot, '0', self::CALC_SCALE) === 0
            ? '0'
            : bcdiv(bcadd($oldValue, $newValue, self::CALC_SCALE), $newLot, self::CALC_SCALE);

        return [$newLot, $newAvgPrice];
    }
}