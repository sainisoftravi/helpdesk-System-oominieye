<?php

namespace App\Console\Commands;

use App\Model\helpdesk\Project\ProjectReportTrigger;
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
        $this->info("Completed. Executed {$ran} trigger(s), sent {$reminders} task comment reminder(s).");
        return self::SUCCESS;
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
