<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'can_view_team_activity')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('can_view_team_activity')->default(false)->after('backup_agent_id');
            });
        }
        if (Schema::hasColumn('users', 'vacation_start_date')) {
            DB::statement('ALTER TABLE users MODIFY vacation_start_date DATETIME NULL');
        }
        if (Schema::hasColumn('users', 'vacation_end_date')) {
            DB::statement('ALTER TABLE users MODIFY vacation_end_date DATETIME NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'can_view_team_activity')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('can_view_team_activity');
            });
        }
    }
};
