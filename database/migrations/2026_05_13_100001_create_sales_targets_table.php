<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Sales Target & KPI Achievement (per-individu).
 *
 * sales_targets: master target bulanan PER KARYAWAN per proyek + KPI definitions.
 * Tiap karyawan di sebuah proyek punya target sendiri yang di-set admin/supervisor.
 * Flow:
 *   Admin → Pilih bulan → Input target tiap karyawan + KPI → Breakdown daily → Publish
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');   // 1-12

            $table->decimal('monthly_target_amount', 15, 2);
            $table->unsignedSmallInteger('working_days_count')->default(0);

            // [{ key, name, target_value, unit, weight }]
            $table->json('kpi_definitions')->nullable();

            $table->enum('status', ['draft', 'published'])->default('draft');

            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->unique(['project_id', 'user_id', 'period_year', 'period_month'], 'sales_targets_proj_user_period_uniq');
            $table->index(['project_id', 'period_year', 'period_month', 'status'], 'sales_targets_proj_period_status_idx');
            $table->index(['user_id', 'period_year', 'period_month'], 'sales_targets_user_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_targets');
    }
};
