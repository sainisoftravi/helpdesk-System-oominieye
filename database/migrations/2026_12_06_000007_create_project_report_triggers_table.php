<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('project_report_triggers')) {
            return;
        }

        Schema::create('project_report_triggers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger_type', 40)->default('status_digest'); // status_digest | overdue_alert | due_soon | stale_task
            $table->string('frequency', 20)->default('daily'); // daily | weekly | monthly
            $table->string('run_time', 10)->default('09:00');
            $table->unsignedTinyInteger('day_of_week')->nullable(); // 0=Sun..6=Sat
            $table->unsignedTinyInteger('day_of_month')->nullable(); // 1..28
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->unsignedInteger('department_id')->nullable()->index();
            $table->unsignedInteger('days_threshold')->default(2);
            $table->string('recipient_mode', 40)->default('owners_and_assignees'); // owners_and_assignees | project_owners | admins | custom
            $table->text('recipient_emails')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_status', 255)->nullable();
            $table->timestamps();

            $table->foreign('department_id')->references('id')->on('department')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_report_triggers');
    }
};
