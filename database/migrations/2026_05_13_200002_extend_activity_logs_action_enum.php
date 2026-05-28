<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah 5 nilai enum baru untuk audit log subtask:
 *   task_added, task_renamed, task_completed, task_reopened, task_removed
 * Additive only — nilai lama tetap valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') return;

        DB::statement("
            ALTER TABLE activity_logs
            MODIFY COLUMN action ENUM(
                'created',
                'updated',
                'status_changed',
                'progress_updated',
                'attachment_added',
                'attachment_removed',
                'completed',
                'delayed_flag',
                'task_added',
                'task_renamed',
                'task_completed',
                'task_reopened',
                'task_removed'
            ) NOT NULL
        ");
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') return;

        $stale = (int) DB::table('activity_logs')
            ->whereIn('action', ['task_added','task_renamed','task_completed','task_reopened','task_removed'])
            ->count();
        if ($stale > 0) {
            throw new \RuntimeException(
                "Rollback dibatalkan: ada {$stale} log subtask. Hapus/migrasikan dulu sebelum down()."
            );
        }

        DB::statement("
            ALTER TABLE activity_logs
            MODIFY COLUMN action ENUM(
                'created',
                'updated',
                'status_changed',
                'progress_updated',
                'attachment_added',
                'attachment_removed',
                'completed',
                'delayed_flag'
            ) NOT NULL
        ");
    }
};
