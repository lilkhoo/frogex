<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attachment untuk daily_tasks — mengikuti pattern ActivityFile (FR-004):
 *   type=file  → path/original_name/mime/size_bytes terisi (path nullable agar link OK)
 *   type=link  → url/label terisi
 *
 * Kedua mode hidup berdampingan di tabel yg sama supaya UI bisa
 * tampilkan satu daftar attachment campur file + link per task.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_task_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();

            $table->enum('type', ['file', 'link'])->default('file');
            $table->string('path', 500)->nullable();          // null untuk type=link
            $table->string('url', 2048)->nullable();          // null untuk type=file
            $table->string('label', 255)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->string('mime', 120)->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->string('note', 500)->nullable();

            $table->timestamps();

            $table->index(['daily_task_id', 'type'], 'daily_task_files_task_type_idx');
            $table->index('uploaded_by', 'daily_task_files_uploader_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_task_files');
    }
};
