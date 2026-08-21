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
        Schema::create('cash_mutations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->date('tanggal')->index();

            // PHP Enum: DEPOSIT, WITHDRAW (App\Enums\CashMutationType)
            $table->string('tipe', 10);

            $table->decimal('jumlah', 15, 2);

            // Running balance, dihitung & disimpan saat insert (PRD Bab 6.7)
            $table->decimal('saldo_kumulatif', 15, 2);

            $table->text('keterangan')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_mutations');
    }
};