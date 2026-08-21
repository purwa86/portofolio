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
        Schema::create('dividends', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('stock_id')
                ->constrained()
                ->restrictOnDelete();

            $table->date('tanggal')->index();

            // Dividend per share
            $table->decimal('dps', 10, 2);

            $table->decimal('lot', 15, 4);

            // Dihitung & disimpan (dps * lot), bukan dihitung ulang tiap render
            $table->decimal('total_diterima', 15, 2);

            $table->text('keterangan')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['stock_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dividends');
    }
};