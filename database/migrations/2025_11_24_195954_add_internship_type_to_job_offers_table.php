<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MySQL-only syntax; other databases get these values in
        // 2026_12_26_000000_allow_all_job_offer_values_outside_mysql
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            return;
        }

        // Modify the project_type enum to include 'internship'
        DB::statement("ALTER TABLE job_offers MODIFY COLUMN project_type ENUM('consulting', 'freelance', 'contract', 'internship') DEFAULT 'consulting'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // MySQL-only syntax; other databases get these values in
        // 2026_12_26_000000_allow_all_job_offer_values_outside_mysql
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            return;
        }

        // Revert back to original enum values
        DB::statement("ALTER TABLE job_offers MODIFY COLUMN project_type ENUM('consulting', 'freelance', 'contract') DEFAULT 'consulting'");
    }
};
