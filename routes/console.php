<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Job harga saham harian jam 18:00 WIB (PRD Bab 5.9).
 */
Schedule::command('investtrack:fetch-harga')
    ->timezone('Asia/Jakarta')
    ->dailyAt('18:00')
    ->withoutOverlapping();

/**
 * Snapshot benchmark (NAV portofolio vs IHSG) jam 18:20 WIB — dijadwalkan
 * SETELAH job harga saham selesai, supaya NAV yang dihitung sudah
 * memakai harga terbaru hari itu (PRD Bab 5.9).
 */
Schedule::command('investtrack:snapshot-benchmark')
    ->timezone('Asia/Jakarta')
    ->dailyAt('18:20')
    ->withoutOverlapping();