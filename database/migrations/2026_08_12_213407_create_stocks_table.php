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
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->string('ticker', 20)->unique();
            $table->string('nama', 150);

            // PHP Enum: SAHAM, LOGAM_MULIA, CRYPTO (PRD Bab 6.2)
            // Disimpan sebagai string, di-cast ke App\Enums\StockCategory di Model.
            $table->string('kategori', 20)->default('SAHAM');

            $table->string('sektor', 50)->nullable();

            // Ticker ditambahkan manual oleh user, TIDAK di $fillable (PRD Bab 5.5)
            $table->boolean('is_custom')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};