<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configurations', function (Blueprint $table) {
            $table->id();

            // Standalone key-value store (PRD Bab 6.10), TANPA foreign key
            // ke users — konsisten desain single-user, sama seperti
            // benchmark_daily.
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('keterangan', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configurations');
    }
};