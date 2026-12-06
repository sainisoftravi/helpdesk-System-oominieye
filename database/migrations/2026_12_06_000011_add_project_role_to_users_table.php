<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'project_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('project_role', 30)->default('project_member')->after('role');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'project_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('project_role');
            });
        }
    }
};
