<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Configuration;
use App\Services\InvestmentStartDateResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * PRD Bab 6.10 — konfigurasi standalone (tidak per-user secara
     * struktural, konsisten desain single-user aplikasi ini).
     */
    public function edit(): View
    {
        $currentValue = Configuration::getValue(InvestmentStartDateResolver::CONFIG_KEY);

        return view('settings.edit', compact('currentValue'));
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $tanggal = $request->validated('tanggal_deposit_pertama');

        if ($tanggal) {
            Configuration::setValue(
                InvestmentStartDateResolver::CONFIG_KEY,
                $tanggal,
                'Tanggal mulai investasi, dipakai untuk hitung Annualized ROE (CAGR)'
            );
        } else {
            // Kosongkan berarti kembali ke deteksi otomatis dari deposit
            // manual pertama (fallback di InvestmentStartDateResolver).
            Configuration::where('key', InvestmentStartDateResolver::CONFIG_KEY)->delete();
        }

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Pengaturan berhasil disimpan.');
    }
}