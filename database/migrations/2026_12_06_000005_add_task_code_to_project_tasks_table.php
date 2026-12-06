<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('project_tasks', 'task_code')) {
            return;
        }

        Schema::table('project_tasks', function (Blueprint $table) {
            $table->string('task_code', 40)->nullable()->after('project_id')->index();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('project_tasks', 'task_code')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn('task_code');
            });
        }
    }
};
