<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('project_owners')) {
            Schema::create('project_owners', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
                $table->unsignedInteger('user_id')->index();
                $table->timestamps();

                $table->unique(['project_id', 'user_id']);
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }

        // Backfill existing projects with their owner_id.
        $projects = DB::table('projects')->whereNotNull('owner_id')->select('id', 'owner_id')->get();
        $now = now();
        foreach ($projects as $p) {
            DB::table('project_owners')->insertOrIgnore([
                'project_id' => $p->id,
                'user_id'    => $p->owner_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_owners');
    }
};
