<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subtask di dalam Activity. Progres aktivitas dihitung otomatis:
 *   progress = round(done_count / total_count * 100)
 * Slider manual di UI digantikan oleh checklist subtask ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->boolean('is_done')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();

            $table->index(['activity_id', 'sort_order']);
            $table->index(['activity_id', 'is_done']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_tasks');
    }
};
