<?php

namespace App\Console\Commands;

use App\Http\Controllers\Agent\helpdesk\ProjectTrashController;
use App\Model\helpdesk\Project\Project;
use App\Model\helpdesk\Project\ProjectReportTrigger;
use App\Model\helpdesk\Project\ProjectTask;
use App\Services\ProjectReportService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RunProjectTriggers extends Command
{
    protected $signature = 'projects:run-triggers';

    protected $description = 'Execute due automated project status digests and task alert triggers';

    public function handle(ProjectReportService $service): int
    {
        $now = Carbon::now();
        $triggers = ProjectReportTrigger::where('is_active', true)->get();
        $ran = 0;

        foreach ($triggers as $trigger) {
            if (!$this->isDue($trigger, $now)) {
                continue;
            }
            $result = $service->executeTrigger($trigger);
            $this->info("[{$trigger->name}] {$result}");
            $ran++;
        }

        $reminders = $service->processTaskCommentReminders();
        $purged = $this->purgeExpiredTrash();
        $this->info("Completed. Executed {$ran} trigger(s), sent {$reminders} task comment reminder(s), purged {$purged} expired trash item(s).");
        return self::SUCCESS;
    }

    private function purgeExpiredTrash(): int
    {
        $days = ProjectTrashController::getRetentionDays();
        if ($days <= 0) {
            return 0;
        }

        $cutoff = Carbon::now()->subDays($days);
        $count = 0;

        $expiredTasks = ProjectTask::onlyTrashed()->where('deleted_at', '<', $cutoff)->get();
        foreach ($expiredTasks as $t) {
            $t->forceDelete();
            $count++;
        }

        $expiredProjects = Project::onlyTrashed()->where('deleted_at', '<', $cutoff)->get();
        foreach ($expiredProjects as $p) {
            ProjectTask::withTrashed()->where('project_id', $p->id)->forceDelete();
            $p->forceDelete();
            $count++;
        }

        return $count;
    }

    private function isDue(ProjectReportTrigger $trigger, Carbon $now): bool
    {
        if ($trigger->frequency === 'weekly' && $trigger->day_of_week !== null) {
            if ((int) $now->dayOfWeek !== (int) $trigger->day_of_week) {
                return false;
            }
        }
        if ($trigger->frequency === 'monthly' && $trigger->day_of_month !== null) {
            if ((int) $now->day !== (int) $trigger->day_of_month) {
                return false;
            }
        }

        $runTime = $trigger->run_time ?: '09:00';
        $scheduledToday = Carbon::today()->setTimeFromTimeString($runTime . ':00');
        if ($now->lt($scheduledToday)) {
            return false;
        }

        if ($trigger->last_run_at && $trigger->last_run_at->isSameDay($now)) {
            return false;
        }

        return true;
    }
}
