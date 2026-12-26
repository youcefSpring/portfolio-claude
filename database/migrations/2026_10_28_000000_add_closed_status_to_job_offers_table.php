<?php

use Illuminate\Database\Migrations\Migration;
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

        // Modify the status enum to include 'closed'
        DB::statement("ALTER TABLE job_offers MODIFY COLUMN status ENUM('active', 'closed', 'filled', 'cancelled') DEFAULT 'active'");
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

        DB::statement("UPDATE job_offers SET status = 'cancelled' WHERE status = 'closed'");
        DB::statement("ALTER TABLE job_offers MODIFY COLUMN status ENUM('active', 'filled', 'cancelled') DEFAULT 'active'");
    }
};
