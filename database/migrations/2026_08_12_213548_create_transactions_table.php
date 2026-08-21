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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            // Diisi dari auth()->id(), bukan dari input form (PRD Bab 6.4)
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Stock tidak boleh dihapus kalau masih punya transaksi terkait
            // (PRD Bab 5.6 & Bab 11 catatan reversibility)
            $table->foreignId('stock_id')
                ->constrained()
                ->restrictOnDelete();

            $table->date('tanggal')->index();

            // PHP Enum: BUY, SELL (App\Enums\TransactionAction)
            $table->string('aksi', 10);

            // Desimal untuk mendukung 0.01 lot aset non-saham (PRD Bab 6.2 & 6.4)
            $table->decimal('lot', 15, 4);

            // Harga eksekusi per lembar/unit
            $table->decimal('harga', 15, 2);

            $table->decimal('fee', 15, 2)->default(0);

            // Dihitung & disimpan, bukan dihitung ulang tiap render
            $table->decimal('total_termasuk_fee', 15, 2);

            $table->text('keterangan')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // Index untuk kolom yang sering dipakai WHERE/ORDER BY (PRD Bab 5.6)
            $table->index('stock_id');
            $table->index(['stock_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};