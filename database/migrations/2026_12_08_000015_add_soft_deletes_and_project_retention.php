<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('projects') && !Schema::hasColumn('projects', 'deleted_at')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->unsignedInteger('deleted_by')->nullable()->after('end_date');
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('project_tasks') && !Schema::hasColumn('project_tasks', 'deleted_at')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->unsignedInteger('deleted_by')->nullable()->after('last_comment_reminder_at');
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('project_settings')) {
            Schema::create('project_settings', function (Blueprint $table) {
                $table->id();
                $table->string('setting_key', 100)->unique();
                $table->string('setting_value', 255)->nullable();
                $table->timestamps();
            });

            DB::table('project_settings')->insert([
                'setting_key'   => 'trash_retention_days',
                'setting_value' => '30',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_settings');
        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'deleted_at')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn(['deleted_by', 'deleted_at']);
            });
        }
        if (Schema::hasTable('projects') && Schema::hasColumn('projects', 'deleted_at')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropColumn(['deleted_by', 'deleted_at']);
            });
        }
    }
};
