<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['selfie_in', 'selfie_out', 'sick_doc', 'leave_doc']);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 80);
            $table->unsignedInteger('size_bytes');
            $table->timestamps();

            $table->index(['attendance_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_files');
    }
};
