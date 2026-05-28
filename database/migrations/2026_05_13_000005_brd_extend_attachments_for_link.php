<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BRD FR-004: dukung attachment via link.
 * Untuk activity_files, request_files, dan attendance_files:
 *   - tambah kolom type ('file'|'link'), default 'file' agar row lama auto-valid
 *   - tambah kolom url & label nullable
 *   - kolom file-only di-loosen ke NULL agar row type='link' tidak perlu mengisi
 *
 * Endpoint upload lama tetap berfungsi tanpa perubahan klien.
 * Pakai ALTER mentah karena tidak ada doctrine/dbal di project ini.
 */
return new class extends Migration
{
    private array $tables = ['activity_files', 'request_files', 'attendance_files'];

    public function up(): void
    {
        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->enum('type', ['file', 'link'])->default('file')->after('id');
                $table->string('url', 2048)->nullable()->after('path');
                $table->string('label', 255)->nullable()->after('url');

                $table->index(['type']);
            });

            if ($isMysql) {
                DB::statement("ALTER TABLE `{$name}` MODIFY COLUMN `path` VARCHAR(255) NULL");
                DB::statement("ALTER TABLE `{$name}` MODIFY COLUMN `original_name` VARCHAR(255) NULL");
                DB::statement("ALTER TABLE `{$name}` MODIFY COLUMN `mime` VARCHAR(80) NULL");
                DB::statement("ALTER TABLE `{$name}` MODIFY COLUMN `size_bytes` INT UNSIGNED NULL");
            }
        }

        // request_files belum punya uploaded_by — tambah sekalian
        if (! Schema::hasColumn('request_files', 'uploaded_by')) {
            Schema::table('request_files', function (Blueprint $table) {
                $table->foreignId('uploaded_by')
                    ->nullable()
                    ->after('label')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('request_files', 'uploaded_by')) {
            Schema::table('request_files', function (Blueprint $table) {
                $table->dropForeign(['uploaded_by']);
                $table->dropColumn('uploaded_by');
            });
        }

        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex([$tableName . '_type_index']);
                $table->dropColumn(['type', 'url', 'label']);
            });

            // NOT NULL revert tidak dilakukan: data link belum tentu sudah
            // dihapus saat rollback, sehingga NULL pada path tetap diperbolehkan.
        }
    }
};
