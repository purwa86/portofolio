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
        Schema::create('stock_prices', function (Blueprint $table) {
            $table->id();

            // 1 baris snapshot harga terakhir per stock (PRD Bab 6.3)
            $table->foreignId('stock_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('harga', 15, 2);

            // PHP Enum: googlefinance_sheet, manual (App\Enums\PriceSource)
            // TIDAK di $fillable (PRD Bab 5.5) — hanya diisi lewat service.
            $table->string('sumber', 30)->default('manual');

            // Kalau true, job harian tidak menimpa harga ini (PRD Bab 4.3)
            $table->boolean('is_locked_manual')->default(false);

            $table->timestamp('diperbarui_pada')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_prices');
    }
};