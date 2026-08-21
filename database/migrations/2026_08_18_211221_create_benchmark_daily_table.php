<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benchmark_daily', function (Blueprint $table) {
            $table->id();

            // 1 baris per hari kerja (PRD Bab 6.8) — standalone, TANPA
            // foreign key ke users, konsisten desain single-user PRD Bab 2.1.
            $table->date('tanggal')->unique();

            $table->decimal('ihsg_close', 15, 2);
            $table->decimal('nav_portfolio', 18, 2);

            // Nullable: baris pertama tidak punya baseline untuk dihitung
            // persentase perubahannya.
            $table->decimal('return_portfolio_pct', 8, 4)->nullable();
            $table->decimal('return_ihsg_pct', 8, 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benchmark_daily');
    }
};