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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            $table->timestamp('timestamp')->useCurrent();

            // PHP Enum: info, warning, error (App\Enums\ActivityLogLevel)
            $table->string('level', 10)->default('info');

            // Nama fungsi/command/service yang mencatat log ini
            $table->string('fungsi', 100);

            $table->string('pesan', 255);

            $table->text('detail')->nullable();

            $table->index(['fungsi', 'timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};