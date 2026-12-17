<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('remember_token');
            }
            if (!Schema::hasColumn('users', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable()->after('last_login_at');
            }
            if (!Schema::hasColumn('users', 'vacation_start_date')) {
                $table->date('vacation_start_date')->nullable()->after('vacation_mode');
            }
            if (!Schema::hasColumn('users', 'vacation_end_date')) {
                $table->date('vacation_end_date')->nullable()->after('vacation_start_date');
            }
            if (!Schema::hasColumn('users', 'backup_agent_id')) {
                $table->unsignedBigInteger('backup_agent_id')->nullable()->after('vacation_end_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['backup_agent_id', 'vacation_end_date', 'vacation_start_date', 'last_seen_at', 'last_login_at'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
