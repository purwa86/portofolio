<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Threshold Sanitasi CAGR
    |--------------------------------------------------------------------------
    |
    | PRD Bab 5.3 menyebut adanya sanitasi CAGR ekstrem (15%, 20%, 50%) yang
    | dipakai versi GAS lama, namun rumus/tier persisnya tidak dijelaskan
    | secara eksplisit di dalam PRD. Nilai di bawah ini adalah ASUMSI
    | REKAYASA yang belum divalidasi terhadap output versi GAS asli
    | (PRD Bab 9.3 & 12). Wajib dikoreksi begitu data pembanding tersedia.
    |
    */

    'cagr_max_percentage' => (float) env('INVESTTRACK_CAGR_MAX', 100.0),
    'cagr_min_percentage' => (float) env('INVESTTRACK_CAGR_MIN', -90.0),

    /*
    | Jumlah hari minimum sebelum CAGR dianggap layak di-annualized.
    | Di bawah ini, hasil sangat sensitif terhadap pembagi hari kecil
    | dan mudah menghasilkan angka ekstrem. Jika durasi masih di bawah
    | ambang ini, sistem fallback ke ROE Total Return (tidak diekstrapolasi).
    */
    'cagr_min_days_for_annualization' => (int) env('INVESTTRACK_CAGR_MIN_DAYS', 7),

];