<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daily Tasks — checklist harian personal per karyawan per proyek.
 *
 * Aturan:
 *   • Tiap entry milik tepat 1 user di 1 project pada 1 tanggal.
 *   • Slate kosong tiap hari (renew daily) — tidak carry-over otomatis.
 *   • User boleh add/remove/toggle task miliknya sendiri.
 *   • Histori per-tanggal tetap tersimpan (untuk laporan & rekap tim).
 *
 * Catatan: entitas terpisah dari activity_tasks (subtask Activity utk progress%).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('title', 200);
            $table->boolean('is_done')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('done_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'project_id', 'date'], 'daily_tasks_user_proj_date_idx');
            $table->index(['project_id', 'date', 'is_done'], 'daily_tasks_proj_date_done_idx');
            $table->index(['user_id', 'date', 'is_done'], 'daily_tasks_user_date_done_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_tasks');
    }
};
