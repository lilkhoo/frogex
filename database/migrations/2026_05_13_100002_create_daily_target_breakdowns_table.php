<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Breakdown harian dari monthly target — auto-generated saat target dibuat.
 * Hanya hari kerja (Mon-Fri) yang dimasukkan supaya weekend tidak mempengaruhi target.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_target_breakdowns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_target_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('target_amount', 15, 2);
            $table->timestamps();

            $table->unique(['sales_target_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_target_breakdowns');
    }
};
