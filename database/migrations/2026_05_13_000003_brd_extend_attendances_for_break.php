<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BRD FR-003: tambah kolom break + perluas enum status.
 * Strictly additive (nullable + default).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->timestamp('break_in_at')->nullable()->after('check_in_distance_m');
            $table->decimal('break_in_lat', 10, 7)->nullable()->after('break_in_at');
            $table->decimal('break_in_lng', 10, 7)->nullable()->after('break_in_lat');

            $table->timestamp('break_out_at')->nullable()->after('break_in_lng');
            $table->decimal('break_out_lat', 10, 7)->nullable()->after('break_out_at');
            $table->decimal('break_out_lng', 10, 7)->nullable()->after('break_out_lat');

            $table->unsignedSmallInteger('total_break_minutes')->nullable()->after('work_minutes');
            $table->unsignedSmallInteger('overbreak_minutes')->nullable()->after('total_break_minutes');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            // Perluas enum status: tambah 'on_break', 'incomplete_break' (additive)
            DB::statement("
                ALTER TABLE attendances
                MODIFY COLUMN status
                ENUM('present','sick','leave','absent','on_break','incomplete_break')
                NOT NULL DEFAULT 'absent'
            ");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $stale = (int) DB::table('attendances')
                ->whereIn('status', ['on_break', 'incomplete_break'])
                ->count();
            if ($stale > 0) {
                throw new \RuntimeException(
                    "Rollback dibatalkan: masih ada {$stale} attendance ber-status on_break/incomplete_break."
                );
            }
            DB::statement("
                ALTER TABLE attendances
                MODIFY COLUMN status
                ENUM('present','sick','leave','absent')
                NOT NULL DEFAULT 'absent'
            ");
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'break_in_at', 'break_in_lat', 'break_in_lng',
                'break_out_at', 'break_out_lat', 'break_out_lng',
                'total_break_minutes', 'overbreak_minutes',
            ]);
        });
    }
};
