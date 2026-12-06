<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('project_task_assignees')) {
            Schema::create('project_task_assignees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('project_tasks')->onDelete('cascade');
                $table->unsignedInteger('user_id')->index();
                $table->timestamps();

                $table->unique(['task_id', 'user_id']);
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }

        // Backfill existing single-assignee records into the pivot table.
        $existingTasks = DB::table('project_tasks')
            ->whereNotNull('assigned_to')
            ->select('id', 'assigned_to')
            ->get();

        $now = now();
        foreach ($existingTasks as $task) {
            DB::table('project_task_assignees')->insertOrIgnore([
                'task_id'    => $task->id,
                'user_id'    => $task->assigned_to,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_assignees');
    }
};
