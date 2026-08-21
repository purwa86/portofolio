<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BenchmarkSnapshotService;
use Illuminate\Console\Command;

class SnapshotBenchmarkCommand extends Command
{
    protected $signature = 'investtrack:snapshot-benchmark {--date= : Tanggal snapshot (Y-m-d), default hari ini} {--ihsg= : Override harga IHSG manual, melewati price source}';

    protected $description = 'Catat snapshot harian NAV portofolio & IHSG untuk grafik benchmark';

    public function __construct(
        private readonly BenchmarkSnapshotService $benchmarkService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $user = User::first();

        if (! $user) {
            $this->warn('Tidak ada user di sistem, snapshot dilewati.');

            return self::SUCCESS;
        }

        $date = $this->option('date') ? new \DateTime($this->option('date')) : null;
        $ihsgOverride = $this->option('ihsg');

        $snapshot = $this->benchmarkService->recordSnapshot($user, $date, $ihsgOverride);

        $this->info("Snapshot tercatat: {$snapshot->tanggal->format('Y-m-d')} — NAV: {$snapshot->nav_portfolio}, IHSG: {$snapshot->ihsg_close}");

        return self::SUCCESS;
    }
}