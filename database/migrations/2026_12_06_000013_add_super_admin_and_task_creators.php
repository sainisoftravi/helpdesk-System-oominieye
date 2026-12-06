<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'is_super_admin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_super_admin')->default(false)->after('role');
            });

            // Promote the primary initial admin account to Super Admin.
            $primaryAdmin = DB::table('users')
                ->where('role', 'admin')
                ->orderBy('id')
                ->first();
            if ($primaryAdmin) {
                DB::table('users')
                    ->where('id', $primaryAdmin->id)
                    ->update(['is_super_admin' => true]);
            }
        }

        if (!Schema::hasTable('project_task_creators')) {
            Schema::create('project_task_creators', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
                $table->unsignedInteger('user_id')->index();
                $table->timestamps();

                $table->unique(['project_id', 'user_id']);
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_creators');
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_super_admin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_super_admin');
            });
        }
    }
};
