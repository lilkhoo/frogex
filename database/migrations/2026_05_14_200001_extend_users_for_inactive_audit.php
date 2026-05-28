<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit trail untuk status karyawan (is_active sudah ada sebelumnya).
 * Strictly additive: semua kolom nullable, no destructive change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('inactive_reason', 20)
                ->nullable()
                ->after('is_active');

            $table->timestamp('deactivated_at')
                ->nullable()
                ->after('inactive_reason');

            $table->foreignId('deactivated_by')
                ->nullable()
                ->after('deactivated_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['deactivated_by']);
            $table->dropColumn(['inactive_reason', 'deactivated_at', 'deactivated_by']);
        });
    }
};
