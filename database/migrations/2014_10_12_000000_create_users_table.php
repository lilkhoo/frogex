<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone', 30)->nullable();
            $table->string('nik', 50)->nullable()->unique();
            $table->string('avatar_path')->nullable();
            $table->boolean('is_super_admin')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('notify_email')->default(false);
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['is_active', 'is_super_admin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
