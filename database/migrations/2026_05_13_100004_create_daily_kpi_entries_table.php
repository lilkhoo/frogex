<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Input "Task KPI" harian oleh karyawan untuk tiap KPI yang didefinisikan admin
 * di sales_targets.kpi_definitions. Satu baris per (user, project, date, kpi_key).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_kpi_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sales_target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_sales_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kpi_key', 80);
            $table->date('date');
            $table->decimal('actual_value', 15, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'project_id', 'date', 'kpi_key'], 'daily_kpi_uniq');
            $table->index(['project_id', 'date', 'kpi_key'], 'daily_kpi_proj_idx');
            $table->index(['sales_target_id', 'kpi_key'], 'daily_kpi_target_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_kpi_entries');
    }
};
