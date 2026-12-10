<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_integration_check_logs')) {
            return;
        }

        // MySQL/MariaDB only — SQLite ignores VARCHAR length and has no MODIFY.
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Health-check failure messages (TLS/cURL URLs) often exceed VARCHAR(255)
        // and crashed admin "Check connection" with SQLSTATE 1406.
        if (Schema::hasColumn('site_integration_check_logs', 'message')) {
            DB::statement('ALTER TABLE `site_integration_check_logs` MODIFY `message` TEXT NULL');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('site_integration_check_logs')) {
            return;
        }

        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasColumn('site_integration_check_logs', 'message')) {
            DB::statement('ALTER TABLE `site_integration_check_logs` MODIFY `message` VARCHAR(255) NULL');
        }
    }
};
