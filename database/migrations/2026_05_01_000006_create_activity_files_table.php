<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->enum('kind', ['progress', 'completion'])->default('progress');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 80);
            $table->unsignedInteger('size_bytes');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['activity_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_files');
    }
};
