<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('project_tasks')) {
            return;
        }

        // Convert any MySQL zero-dates or pre-1970 dates to NULL.
        DB::statement("UPDATE project_tasks SET start_date = NULL WHERE start_date IS NOT NULL AND (CAST(start_date AS CHAR) = '0000-00-00' OR start_date < '1970-01-01')");
        DB::statement("UPDATE project_tasks SET end_date = NULL WHERE end_date IS NOT NULL AND (CAST(end_date AS CHAR) = '0000-00-00' OR end_date < '1970-01-01')");
    }

    public function down(): void
    {
        // Data cleanup only.
    }
};
