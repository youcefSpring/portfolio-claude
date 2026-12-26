<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * MySQL already allows "internship" and "closed" through earlier
     * migrations. SQLite did not, so saving either value failed there.
     */
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            return;
        }

        Schema::table('job_offers', function (Blueprint $table) {
            $table->enum('project_type', ['consulting', 'freelance', 'contract', 'internship'])->default('consulting')->change();
            $table->enum('status', ['active', 'closed', 'filled', 'cancelled'])->default('active')->change();
        });
    }

    /**
     * Nothing to undo: narrowing the values again could reject existing rows.
     */
    public function down(): void
    {
        //
    }
};
