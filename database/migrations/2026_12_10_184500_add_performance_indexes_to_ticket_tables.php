<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        try {
            $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);

            return !empty($rows);
        } catch (\Throwable $e) {
            return true;
        }
    }

    public function up(): void
    {
        if (Schema::hasTable('tickets') && !$this->hasIndex('tickets', 'idx_tickets_status_dept_assigned_due')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->index(['status', 'dept_id', 'assigned_to', 'duedate'], 'idx_tickets_status_dept_assigned_due');
            });
        }

        if (Schema::hasTable('ticket_thread') && !$this->hasIndex('ticket_thread', 'idx_ticket_thread_ticket_internal_updated')) {
            Schema::table('ticket_thread', function (Blueprint $table) {
                $table->index(['ticket_id', 'is_internal', 'updated_at'], 'idx_ticket_thread_ticket_internal_updated');
            });
        }

        if (Schema::hasTable('ticket_collaborator') && !$this->hasIndex('ticket_collaborator', 'idx_ticket_collab_ticket_id')) {
            Schema::table('ticket_collaborator', function (Blueprint $table) {
                $table->index(['ticket_id'], 'idx_ticket_collab_ticket_id');
            });
        }

        if (Schema::hasTable('ticket_attachment') && !$this->hasIndex('ticket_attachment', 'idx_ticket_attach_thread_id')) {
            Schema::table('ticket_attachment', function (Blueprint $table) {
                $table->index(['thread_id'], 'idx_ticket_attach_thread_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tickets') && $this->hasIndex('tickets', 'idx_tickets_status_dept_assigned_due')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->dropIndex('idx_tickets_status_dept_assigned_due');
            });
        }
        if (Schema::hasTable('ticket_thread') && $this->hasIndex('ticket_thread', 'idx_ticket_thread_ticket_internal_updated')) {
            Schema::table('ticket_thread', function (Blueprint $table) {
                $table->dropIndex('idx_ticket_thread_ticket_internal_updated');
            });
        }
        if (Schema::hasTable('ticket_collaborator') && $this->hasIndex('ticket_collaborator', 'idx_ticket_collab_ticket_id')) {
            Schema::table('ticket_collaborator', function (Blueprint $table) {
                $table->dropIndex('idx_ticket_collab_ticket_id');
            });
        }
        if (Schema::hasTable('ticket_attachment') && $this->hasIndex('ticket_attachment', 'idx_ticket_attach_thread_id')) {
            Schema::table('ticket_attachment', function (Blueprint $table) {
                $table->dropIndex('idx_ticket_attach_thread_id');
            });
        }
    }
};
