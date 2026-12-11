<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'country')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('country', 120)->nullable()->after('country_code');
            });
        }

        if (Schema::hasTable('teams')) {
            Schema::table('teams', function (Blueprint $table) {
                if (!Schema::hasColumn('teams', 'country')) {
                    $table->string('country', 120)->nullable()->after('team_lead');
                }
                if (!Schema::hasColumn('teams', 'default_agent_id')) {
                    $table->unsignedBigInteger('default_agent_id')->nullable()->after('country');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'country')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('country');
            });
        }

        if (Schema::hasTable('teams')) {
            Schema::table('teams', function (Blueprint $table) {
                if (Schema::hasColumn('teams', 'default_agent_id')) {
                    $table->dropColumn('default_agent_id');
                }
                if (Schema::hasColumn('teams', 'country')) {
                    $table->dropColumn('country');
                }
            });
        }
    }
};
