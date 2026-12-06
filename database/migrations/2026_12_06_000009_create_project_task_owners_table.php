<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('project_task_owners')) {
            Schema::create('project_task_owners', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('project_tasks')->onDelete('cascade');
                $table->unsignedInteger('user_id')->index();
                $table->timestamps();

                $table->unique(['task_id', 'user_id']);
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }

        // Backfill existing tasks with their creator / project owner.
        $tasks = DB::table('project_tasks')
            ->join('projects', 'projects.id', '=', 'project_tasks.project_id')
            ->select('project_tasks.id as task_id', 'project_tasks.created_by', 'projects.owner_id')
            ->get();

        $now = now();
        foreach ($tasks as $row) {
            $ownerId = $row->owner_id ?: $row->created_by;
            if ($ownerId) {
                DB::table('project_task_owners')->insertOrIgnore([
                    'task_id'    => $row->task_id,
                    'user_id'    => $ownerId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_owners');
    }
};
