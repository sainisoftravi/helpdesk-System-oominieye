<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('work_shifts')) {
            Schema::create('work_shifts', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('country', 100);
                $table->string('timezone', 100)->default('UTC');
                $table->string('start_time', 10)->default('09:00');
                $table->string('end_time', 10)->default('18:00');
                $table->string('working_days', 30)->default('1,2,3,4,5'); // 1=Mon .. 7=Sun
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'work_shift_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('work_shift_id')->nullable()->after('agent_tzone')
                    ->constrained('work_shifts')->nullOnDelete();
            });
        }

        if (Schema::hasTable('project_tasks') && !Schema::hasColumn('project_tasks', 'comment_reminder_enabled')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->boolean('comment_reminder_enabled')->default(false)->after('progress');
                $table->string('comment_reminder_mode', 30)->default('before_shift_end')->after('comment_reminder_enabled');
                $table->unsignedInteger('comment_reminder_minutes')->default(60)->after('comment_reminder_mode');
                $table->unsignedInteger('comment_reminder_hours')->default(4)->after('comment_reminder_minutes');
                $table->timestamp('last_comment_reminder_at')->nullable()->after('comment_reminder_hours');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'comment_reminder_enabled')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn([
                    'comment_reminder_enabled',
                    'comment_reminder_mode',
                    'comment_reminder_minutes',
                    'comment_reminder_hours',
                    'last_comment_reminder_at',
                ]);
            });
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'work_shift_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('work_shift_id');
            });
        }
        Schema::dropIfExists('work_shifts');
    }
};
