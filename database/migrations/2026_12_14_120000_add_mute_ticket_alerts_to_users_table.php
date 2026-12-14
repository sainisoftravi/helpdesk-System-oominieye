<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'mute_ticket_alerts')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('mute_ticket_alerts')->default(false)->after('country');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'mute_ticket_alerts')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('mute_ticket_alerts');
            });
        }
    }
};
