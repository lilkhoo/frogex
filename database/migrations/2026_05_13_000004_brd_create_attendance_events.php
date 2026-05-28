<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BRD FR-003 + FR-005: log tiap percobaan absen (sukses/gagal) untuk audit.
 * Tabel BARU, tidak menyentuh skema attendances yang sudah jalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();

            $table->enum('event_type', ['check_in', 'break_in', 'break_out', 'check_out']);

            $table->timestamp('occurred_at')->useCurrent();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedSmallInteger('accuracy_m')->nullable();
            $table->unsignedInteger('distance_m')->nullable();

            $table->enum('result', [
                'allowed',
                'blocked_out_of_radius',
                'blocked_no_gps',
                'blocked_low_accuracy',
                'blocked_business_rule',
            ])->default('allowed');

            $table->string('reason')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'occurred_at']);
            $table->index(['project_id', 'event_type', 'occurred_at']);
            $table->index(['result']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_events');
    }
};
