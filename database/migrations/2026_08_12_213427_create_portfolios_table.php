<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();

            // 1 baris per ticker aktif (PRD Bab 6.5)
            $table->foreignId('stock_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            // Lot desimal untuk mendukung 0.01 lot crypto/logam mulia (PRD Bab 6.2)
            $table->decimal('lot', 15, 4)->default(0);

            // Weighted average buy price berjalan
            $table->decimal('avg_price', 15, 2)->default(0);

            $table->decimal('total_invested', 15, 2)->default(0);

            $table->timestamp('updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolios');
    }
};