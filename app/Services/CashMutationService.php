<?php

namespace App\Services;

use App\Enums\CashMutationType;
use App\Exceptions\InsufficientSaldoException;
use App\Models\CashMutation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CashMutationService
{
    private const CALC_SCALE = 10;

    public function __construct(
        private readonly CashSummaryService $cashSummaryService,
    ) {
    }

    public function recordMutation(array $data): CashMutation
    {
        return DB::transaction(function () use ($data) {
            $userId = $data['user_id'] ?? null;
            unset($data['user_id']);

            $mutation = new CashMutation($data);
            $mutation->forceFill(['saldo_kumulatif' => '0.00']);

            if ($userId !== null) {
                $mutation->forceFill(['user_id' => $userId]);
            }

            $mutation->save();

            $this->recalculateAllForUser(User::findOrFail($mutation->user_id));

            return $mutation->refresh();
        });
    }

    public function updateMutation(CashMutation $mutation, array $data): CashMutation
    {
        return DB::transaction(function () use ($mutation, $data) {
            $mutation->update($data);

            $this->recalculateAllForUser(User::findOrFail($mutation->user_id));

            return $mutation->refresh();
        });
    }

    public function deleteMutation(CashMutation $mutation): void
    {
        DB::transaction(function () use ($mutation) {
            $user = User::findOrFail($mutation->user_id);

            $mutation->delete();

            $this->recalculateAllForUser($user);
        });
    }

    /**
     * Catat mutasi kas OTOMATIS bersumber dari Transaction (BUY/SELL)
     * atau Dividend. Sengaja TIDAK membungkus DB::transaction sendiri —
     * dipanggil dari DALAM transaction milik caller (TransactionFifoService/
     * DividendService) agar atomik dengan penyimpanan Transaction/Dividend.
     */
    public function recordLinkedMutation(
        int $userId,
        string $tanggal,
        CashMutationType $tipe,
        string $jumlah,
        string $sourceType,
        int $sourceId,
        ?string $keterangan = null,
    ): CashMutation {
        $mutation = new CashMutation([
            'tanggal' => $tanggal,
            'tipe' => $tipe->value,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
        ]);

        $mutation->forceFill([
            'user_id' => $userId,
            'saldo_kumulatif' => '0.00',
            'source_type' => $sourceType,
            'source_id' => $sourceId,
        ]);

        $mutation->save();

        $this->recalculateAllForUser(User::findOrFail($userId));

        return $mutation->refresh();
    }

    /**
     * Perbarui mutasi kas otomatis milik sebuah Transaction/Dividend.
     * Jika belum ada link (transaksi dibuat sebelum fitur ini ada, atau
     * lewat Eloquent langsung tanpa service), SENGAJA di-skip tanpa
     * membuat mutasi baru — mencegah efek samping tak terduga.
     */
    public function updateLinkedMutation(
        string $sourceType,
        int $sourceId,
        string $tanggal,
        CashMutationType $tipe,
        string $jumlah,
    ): void {
        $mutation = CashMutation::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        if (! $mutation) {
            return;
        }

        $userId = $mutation->user_id;

        $mutation->forceFill([
            'tanggal' => $tanggal,
            'tipe' => $tipe->value,
            'jumlah' => $jumlah,
        ])->save();

        $this->recalculateAllForUser(User::findOrFail($userId));
    }

    public function deleteLinkedMutation(string $sourceType, int $sourceId): void
    {
        $mutation = CashMutation::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        if (! $mutation) {
            return;
        }

        $userId = $mutation->user_id;

        $mutation->delete();

        $this->recalculateAllForUser(User::findOrFail($userId));
    }

    /**
     * Cari ID mutasi kas yang ter-link ke Transaction/Dividend, dipakai
     * Form Request untuk exclude mutasi ini sendiri saat validasi edit.
     */
    public function findLinkedMutationId(string $sourceType, int $sourceId): ?int
    {
        return CashMutation::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->value('id');
    }

    public function recalculateAllForUser(User $user): void
    {
        $mutations = CashMutation::where('user_id', $user->id)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $runningBalance = '0';

        foreach ($mutations as $mutation) {
            $jumlah = (string) $mutation->jumlah;

            $runningBalance = $mutation->tipe === CashMutationType::DEPOSIT
                ? bcadd($runningBalance, $jumlah, self::CALC_SCALE)
                : bcsub($runningBalance, $jumlah, self::CALC_SCALE);

            if (bccomp($runningBalance, '0', self::CALC_SCALE) === -1) {
                throw new InsufficientSaldoException(
                    "Penarikan pada mutasi tanggal {$mutation->tanggal->toDateString()} ".
                    'membuat saldo kas menjadi negatif.'
                );
            }

            $mutation->forceFill([
                'saldo_kumulatif' => bcadd($runningBalance, '0', 2),
            ])->saveQuietly();
        }
    }

    public function hasSufficientSaldo(User $user, string $jumlah, ?int $excludeMutationId = null): bool
    {
        $currentSaldo = $this->cashSummaryService->saldoKasTerkini($user);

        if ($excludeMutationId !== null) {
            $oldMutation = CashMutation::find($excludeMutationId);

            if ($oldMutation && $oldMutation->user_id === $user->id
                && $oldMutation->tipe === CashMutationType::WITHDRAW) {
                $currentSaldo = bcadd($currentSaldo, (string) $oldMutation->jumlah, self::CALC_SCALE);
            }
        }

        return bccomp($jumlah, $currentSaldo, self::CALC_SCALE) <= 0;
    }
}