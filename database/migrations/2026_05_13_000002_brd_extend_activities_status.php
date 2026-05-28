<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BRD FR-001: tambah enum value 'cancelled' di activities.status.
 * Aman karena hanya menambah value baru — data lama tetap valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE activities
                MODIFY COLUMN status
                ENUM('planned','in_progress','completed','delayed','cancelled')
                NOT NULL DEFAULT 'planned'
            ");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        // Safety: jangan revert kalau masih ada data ber-status cancelled
        $count = (int) DB::table('activities')->where('status', 'cancelled')->count();
        if ($count > 0) {
            throw new \RuntimeException(
                "Rollback dibatalkan: masih ada {$count} activity ber-status 'cancelled'. " .
                "Migrasikan dulu ke status lain sebelum down()."
            );
        }

        DB::statement("
            ALTER TABLE activities
            MODIFY COLUMN status
            ENUM('planned','in_progress','completed','delayed')
            NOT NULL DEFAULT 'planned'
        ");
    }
};
