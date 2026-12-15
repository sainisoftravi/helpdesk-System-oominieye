<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'director_dept_ids')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('director_dept_ids')->nullable()->after('mute_ticket_alerts');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'director_dept_ids')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('director_dept_ids');
            });
        }
    }
};
