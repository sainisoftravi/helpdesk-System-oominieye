<?php

namespace App\Services;

use App\Http\Controllers\Common\PhpMailController;
use App\Model\helpdesk\Project\Project;
use App\Model\helpdesk\Project\ProjectNotification;
use App\Model\helpdesk\Project\ProjectReportTrigger;
use App\Model\helpdesk\Project\ProjectTask;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ProjectReportService
{
    public function buildDashboardData(array $filters = []): array
    {
        $projectQuery = Project::with(['owner', 'department'])->orderBy('code')->orderBy('id');

        if (!empty($filters['department_id'])) {
            $projectQuery->where('department_id', (int) $filters['department_id']);
        }
        if (!empty($filters['project_id'])) {
            $projectQuery->where('id', (int) $filters['project_id']);
        }
        if (!empty($filters['project_status'])) {
            $projectQuery->where('status', $filters['project_status']);
        }

        $projects = $projectQuery->get();
        $projectIds = $projects->pluck('id')->all();

        $projectStats = [
            'total'     => $projects->count(),
            'active'    => $projects->where('status', 'active')->count(),
            'on_hold'   => $projects->where('status', 'on_hold')->count(),
            'completed' => $projects->where('status', 'completed')->count(),
            'archived'  => $projects->where('status', 'archived')->count(),
        ];

        $taskQuery = ProjectTask::with(['project.department', 'project.owner', 'assignee', 'assignees', 'creator'])
            ->whereIn('project_id', !empty($projectIds) ? $projectIds : [-1])
            ->orderBy('id');

        if (!empty($filters['task_status'])) {
            $taskQuery->where('status', $filters['task_status']);
        }
        if (!empty($filters['priority'])) {
            $taskQuery->where('priority', $filters['priority']);
        }
        if (!empty($filters['assigned_to'])) {
            $uid = (int) $filters['assigned_to'];
            $taskQuery->where(function ($q) use ($uid) {
                $q->where('assigned_to', $uid)
                  ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $uid));
            });
        }
        if (!empty($filters['date_from'])) {
            $from = $filters['date_from'];
            $taskQuery->where(function ($q) use ($from) {
                $q->whereDate('start_date', '>=', $from)
                  ->orWhereDate('end_date', '>=', $from);
            });
        }
        if (!empty($filters['date_to'])) {
            $to = $filters['date_to'];
            $taskQuery->where(function ($q) use ($to) {
                $q->whereDate('end_date', '<=', $to)
                  ->orWhereDate('start_date', '<=', $to);
            });
        }
        if (!empty($filters['overdue_only'])) {
            $taskQuery->where('status', '!=', 'completed')
                ->whereNotNull('end_date')
                ->whereDate('end_date', '<', Carbon::today());
        }

        $tasks = $taskQuery->get();

        $openCount = $tasks->where('status', 'todo')->count();
        $inProgressCount = $tasks->where('status', 'in_progress')->count();
        $reviewCount = $tasks->where('status', 'review')->count();
        $closedCount = $tasks->where('status', 'completed')->count();
        $overdueCount = $tasks->filter(fn (ProjectTask $t) => $t->isOverdue())->count();

        $taskStats = [
            'total'       => $tasks->count(),
            'open'        => $openCount,
            'running'     => $inProgressCount + $reviewCount,
            'in_progress' => $inProgressCount,
            'review'      => $reviewCount,
            'closed'      => $closedCount,
            'overdue'     => $overdueCount,
        ];

        $soonCutoff = Carbon::today()->addDays(2);
        $tasksByProject = $tasks->groupBy('project_id');
        $projectBreakdown = $projects->map(function (Project $project) use ($tasksByProject, $soonCutoff) {
            /** @var Collection $pTasks */
            $pTasks = $tasksByProject->get($project->id, collect());
            $total = $pTasks->count();
            $open = $pTasks->where('status', 'todo')->count();
            $running = $pTasks->whereIn('status', ['in_progress', 'review'])->count();
            $closed = $pTasks->where('status', 'completed')->count();
            $overdue = $pTasks->filter(fn (ProjectTask $t) => $t->isOverdue())->count();
            $dueSoon = $pTasks->filter(function (ProjectTask $t) use ($soonCutoff) {
                return $t->status !== 'completed'
                    && $t->end_date !== null
                    && !$t->isOverdue()
                    && $t->end_date->lte($soonCutoff);
            })->count();

            $pct = $total > 0 ? (int) round($pTasks->sum('progress') / $total) : 0;
            $pendingPct = $total > 0 ? max(0, 100 - $pct) : 0;
            $health = $overdue > 0 ? 'Delayed' : ($dueSoon > 0 ? 'At Risk' : 'On Track');

            return [
                'project'     => $project,
                'total'       => $total,
                'open'        => $open,
                'running'     => $running,
                'closed'      => $closed,
                'overdue'     => $overdue,
                'pct'         => $pct,
                'pending_pct' => $pendingPct,
                'health'      => $health,
            ];
        })->values();

        $workloadMap = [];
        foreach ($tasks as $task) {
            $assignees = $task->allAssignees();
            if ($assignees->isEmpty()) {
                continue;
            }
            foreach ($assignees as $person) {
                if (!isset($workloadMap[$person->id])) {
                    $workloadMap[$person->id] = [
                        'user'    => $person,
                        'total'   => 0,
                        'open'    => 0,
                        'running' => 0,
                        'closed'  => 0,
                        'overdue' => 0,
                    ];
                }
                $workloadMap[$person->id]['total']++;
                if ($task->status === 'todo') {
                    $workloadMap[$person->id]['open']++;
                } elseif (in_array($task->status, ['in_progress', 'review'], true)) {
                    $workloadMap[$person->id]['running']++;
                } elseif ($task->status === 'completed') {
                    $workloadMap[$person->id]['closed']++;
                }
                if ($task->isOverdue()) {
                    $workloadMap[$person->id]['overdue']++;
                }
            }
        }

        $userWorkload = collect($workloadMap)
            ->sortByDesc('total')
            ->values();

        return [
            'projects'         => $projects,
            'projectStats'     => $projectStats,
            'taskStats'        => $taskStats,
            'projectBreakdown' => $projectBreakdown,
            'userWorkload'     => $userWorkload,
            'tasks'            => $tasks,
        ];
    }

    public function buildReportHtml(array $data, array $filters = [], string $title = 'Project & Task Status Report'): string
    {
        $ps = $data['projectStats'];
        $ts = $data['taskStats'];
        $generatedAt = Carbon::now('Asia/Kolkata')->format('d M Y H:i');
        $logoUrl = asset('lb-faveo/media/images/logo.png?v=2');
        $overallPct = $ts['total'] > 0 ? round(($ts['closed'] / $ts['total']) * 100) : 0;

        $html = "<div style=\"font-family: Arial, sans-serif; color: #222; max-width: 960px; margin: 0 auto;\">"
            . "<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-bottom: 2px solid #0d6efd; padding-bottom: 10px; margin-bottom: 14px;\">"
            . "<tr>"
            . "<td align=\"left\" valign=\"middle\" width=\"160\"><img src=\"" . e($logoUrl) . "\" alt=\"OomniEye Helpdesk\" height=\"42\" style=\"height: 42px; max-height: 42px; width: auto; display: block;\"></td>"
            . "<td align=\"right\" valign=\"middle\">"
            . "<div style=\"font-size: 18px; font-weight: bold; color: #0d6efd;\">OomniEye Helpdesk &mdash; " . e($title) . "</div>"
            . "<div style=\"font-size: 11px; color: #666;\">Generated on {$generatedAt}</div>"
            . "</td>"
            . "</tr></table>";

        // 5 KPI Cards row
        $html .= "<table width=\"100%\" cellpadding=\"6\" cellspacing=\"6\" style=\"margin-bottom: 14px; border-collapse: separate;\"><tr>"
            . "<td width=\"20%\" valign=\"top\" style=\"border: 1px solid #dee2e6; border-left: 4px solid #0d6efd; border-radius: 4px; background: #fff;\">"
            . "<div style=\"font-size: 11px; color: #6c757d;\">Total Projects</div>"
            . "<div style=\"font-size: 20px; font-weight: bold;\">{$ps['total']}</div>"
            . "<div style=\"font-size: 11px; color: #6c757d;\">Active: <strong>{$ps['active']}</strong> | Hold: <strong>{$ps['on_hold']}</strong> | Done: <strong>{$ps['completed']}</strong></div>"
            . "</td>"
            . "<td width=\"20%\" valign=\"top\" style=\"border: 1px solid #dee2e6; border-left: 4px solid #6c757d; border-radius: 4px; background: #fff;\">"
            . "<div style=\"font-size: 11px; color: #6c757d;\">Open Tasks (To Do)</div>"
            . "<div style=\"font-size: 20px; font-weight: bold;\">{$ts['open']}</div>"
            . "<div style=\"font-size: 11px; color: #6c757d;\">of {$ts['total']} total</div>"
            . "</td>"
            . "<td width=\"20%\" valign=\"top\" style=\"border: 1px solid #dee2e6; border-left: 4px solid #0dcaf0; border-radius: 4px; background: #fff;\">"
            . "<div style=\"font-size: 11px; color: #6c757d;\">Running Tasks</div>"
            . "<div style=\"font-size: 20px; font-weight: bold; color: #0dcaf0;\">{$ts['running']}</div>"
            . "<div style=\"font-size: 11px; color: #6c757d;\">In Progress: {$ts['in_progress']} | Review: {$ts['review']}</div>"
            . "</td>"
            . "<td width=\"20%\" valign=\"top\" style=\"border: 1px solid #dee2e6; border-left: 4px solid #198754; border-radius: 4px; background: #fff;\">"
            . "<div style=\"font-size: 11px; color: #6c757d;\">Closed Tasks</div>"
            . "<div style=\"font-size: 20px; font-weight: bold; color: #198754;\">{$ts['closed']}</div>"
            . "<div style=\"font-size: 11px; color: #6c757d;\">{$overallPct}% completed</div>"
            . "</td>"
            . "<td width=\"20%\" valign=\"top\" style=\"border: 1px solid #dee2e6; border-left: 4px solid #dc3545; border-radius: 4px; background: #fff;\">"
            . "<div style=\"font-size: 11px; color: #6c757d;\">Overdue Tasks</div>"
            . "<div style=\"font-size: 20px; font-weight: bold; color: #dc3545;\">{$ts['overdue']}</div>"
            . "<div style=\"font-size: 11px; color: #6c757d;\">Past end date &amp; not closed</div>"
            . "</td>"
            . "</tr></table>";

        if ($ts['total'] > 0) {
            $openPct = round(($ts['open'] / $ts['total']) * 100, 1);
            $runPct = round(($ts['running'] / $ts['total']) * 100, 1);
            $closedPct = round(($ts['closed'] / $ts['total']) * 100, 1);
            $html .= "<div style=\"border: 1px solid #dee2e6; border-radius: 4px; padding: 8px 10px; margin-bottom: 14px;\">"
                . "<div style=\"font-size: 12px; margin-bottom: 6px;\"><strong>Task Distribution</strong> ({$ts['total']} tasks) &mdash; "
                . "<span style=\"background:#6c757d;color:#fff;padding:2px 6px;border-radius:3px;font-size:10px;\">Open {$openPct}%</span> "
                . "<span style=\"background:#0dcaf0;color:#000;padding:2px 6px;border-radius:3px;font-size:10px;\">Running {$runPct}%</span> "
                . "<span style=\"background:#198754;color:#fff;padding:2px 6px;border-radius:3px;font-size:10px;\">Closed {$closedPct}%</span>"
                . "</div>"
                . "<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"height: 16px; border-radius: 3px; overflow: hidden;\"><tr>"
                . ($openPct > 0 ? "<td width=\"{$openPct}%\" style=\"background:#6c757d;color:#fff;font-size:10px;text-align:center;\">{$ts['open']} Open</td>" : '')
                . ($runPct > 0 ? "<td width=\"{$runPct}%\" style=\"background:#0dcaf0;color:#000;font-size:10px;text-align:center;\">{$ts['running']} Running</td>" : '')
                . ($closedPct > 0 ? "<td width=\"{$closedPct}%\" style=\"background:#198754;color:#fff;font-size:10px;text-align:center;\">{$ts['closed']} Closed</td>" : '')
                . "</tr></table></div>";
        }

        // Project-Wise Task Status
        $html .= "<h3 style=\"margin: 0 0 6px 0; font-size: 14px;\">Project-Wise Task Status</h3>"
            . "<table cellpadding=\"6\" cellspacing=\"0\" border=\"1\" style=\"border-collapse: collapse; width: 100%; margin-bottom: 14px; border-color: #dee2e6; font-size: 12px;\">"
            . "<tr style=\"background: #f8f9fa;\">"
            . "<th align=\"left\">Code</th><th align=\"left\">Project</th>"
            . "<th>Health</th><th>Total</th><th>Open</th><th>Running</th><th>Closed</th><th>Overdue</th><th>Done / Pending</th>"
            . "</tr>";

        foreach ($data['projectBreakdown'] as $row) {
            /** @var Project $p */
            $p = $row['project'];
            $deptName = $p->department ? $p->department->name : '-';
            $healthStyle = match ($row['health']) {
                'Delayed' => 'background:#dc3545;color:#fff;',
                'At Risk' => 'background:#ffc107;color:#000;',
                default   => 'background:#198754;color:#fff;',
            };
            $pendingPct = $row['pending_pct'] ?? max(0, 100 - $row['pct']);
            $html .= "<tr>"
                . "<td><span style=\"background:#f8f9fa;border:1px solid #ccc;padding:2px 5px;border-radius:3px;\">" . e($p->code) . "</span></td>"
                . "<td><strong>" . e($p->name) . "</strong><div style=\"font-size:11px;color:#6c757d;\">" . e($deptName) . "</div></td>"
                . "<td align=\"center\"><span style=\"{$healthStyle}padding:2px 6px;border-radius:3px;font-size:10px;\">" . e($row['health']) . "</span></td>"
                . "<td align=\"center\">{$row['total']}</td>"
                . "<td align=\"center\">{$row['open']}</td>"
                . "<td align=\"center\" style=\"color:#0dcaf0;font-weight:bold;\">{$row['running']}</td>"
                . "<td align=\"center\" style=\"color:#198754;font-weight:bold;\">{$row['closed']}</td>"
                . "<td align=\"center\" style=\"color:#dc3545;font-weight:bold;\">{$row['overdue']}</td>"
                . "<td align=\"center\"><strong>{$row['pct']}%</strong> Done<div style=\"font-size:10px;color:#6c757d;\">{$pendingPct}% Pending</div></td>"
                . "</tr>";
        }
        if ($data['projectBreakdown']->isEmpty()) {
            $html .= "<tr><td colspan=\"9\" align=\"center\">No matching projects found.</td></tr>";
        }
        $html .= "</table>";

        // Tasks Assigned to Users
        if ($data['userWorkload']->isNotEmpty()) {
            $html .= "<h3 style=\"margin: 0 0 6px 0; font-size: 14px;\">Tasks Assigned to Users</h3>"
                . "<table cellpadding=\"6\" cellspacing=\"0\" border=\"1\" style=\"border-collapse: collapse; width: 100%; margin-bottom: 14px; border-color: #dee2e6; font-size: 12px;\">"
                . "<tr style=\"background: #f8f9fa;\">"
                . "<th align=\"left\">User</th><th>Total</th><th>Open</th><th>Running</th><th>Closed</th><th>Overdue</th>"
                . "</tr>";

            foreach ($data['userWorkload'] as $uRow) {
                $uName = trim($uRow['user']->first_name . ' ' . $uRow['user']->last_name) ?: $uRow['user']->user_name;
                $html .= "<tr>"
                    . "<td>" . e($uName) . "</td>"
                    . "<td align=\"center\"><strong>{$uRow['total']}</strong></td>"
                    . "<td align=\"center\">{$uRow['open']}</td>"
                    . "<td align=\"center\" style=\"color:#0dcaf0;font-weight:bold;\">{$uRow['running']}</td>"
                    . "<td align=\"center\" style=\"color:#198754;font-weight:bold;\">{$uRow['closed']}</td>"
                    . "<td align=\"center\" style=\"color:#dc3545;font-weight:bold;\">{$uRow['overdue']}</td>"
                    . "</tr>";
            }
            $html .= "</table>";
        }

        // Filtered Tasks
        $html .= "<h3 style=\"margin: 0 0 6px 0; font-size: 14px;\">Tasks (" . $data['tasks']->count() . ")</h3>"
            . "<table cellpadding=\"6\" cellspacing=\"0\" border=\"1\" style=\"border-collapse: collapse; width: 100%; border-color: #dee2e6; font-size: 12px;\">"
            . "<tr style=\"background: #f8f9fa;\">"
            . "<th align=\"left\">Task Code</th><th align=\"left\">Project</th><th align=\"left\">Title</th>"
            . "<th align=\"left\">Assigned To</th><th>Priority</th><th>Status &amp; %</th><th>Created</th><th>Due Date</th>"
            . "</tr>";

        foreach ($data['tasks'] as $task) {
            $tCode = $task->task_code ?: ('T-' . $task->id);
            $pName = $task->project ? $task->project->name : '-';
            $assigneeNames = $task->allAssignees()->map(fn ($u) => trim($u->first_name . ' ' . $u->last_name))->implode(', ') ?: 'Unassigned';
            $overdueTag = $task->isOverdue() ? " <span style=\"background:#dc3545;color:#fff;padding:1px 5px;border-radius:3px;font-size:10px;\">Overdue</span>" : '';
            $statusLabel = ucwords(str_replace('_', ' ', $task->status));
            $donePct = (int) $task->progress;
            $pendPct = $task->pendingPercentage();
            $createdStr = $task->created_at ? $task->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') : '-';
            $dueStr = $task->end_date ? $task->end_date->format('d M Y') : '-';

            $html .= "<tr>"
                . "<td>" . e($tCode) . "</td>"
                . "<td>" . e($pName) . "</td>"
                . "<td><strong>" . e($task->title) . "</strong>{$overdueTag}</td>"
                . "<td>" . e($assigneeNames) . "</td>"
                . "<td align=\"center\">" . e(ucfirst($task->priority)) . "</td>"
                . "<td align=\"center\">{$statusLabel}<div>"
                . "<span style=\"background:#198754;color:#fff;padding:1px 5px;border-radius:3px;font-size:10px;\">{$donePct}% Done</span> "
                . "<span style=\"background:#ffc107;color:#000;padding:1px 5px;border-radius:3px;font-size:10px;\">{$pendPct}% Pending</span>"
                . "</div></td>"
                . "<td align=\"center\">" . e($createdStr) . "</td>"
                . "<td align=\"center\">" . e($dueStr) . "</td>"
                . "</tr>";
        }
        if ($data['tasks']->isEmpty()) {
            $html .= "<tr><td colspan=\"8\" align=\"center\">No tasks match the selected filters.</td></tr>";
        }
        $html .= "</table></div>";

        return $html;
    }

    public function resolveTriggerRecipients(ProjectReportTrigger $trigger, Collection $tasks = null): array
    {
        $emails = [];

        if ($trigger->recipient_mode === 'custom' && !empty($trigger->recipient_emails)) {
            foreach (explode(',', $trigger->recipient_emails) as $raw) {
                $addr = trim($raw);
                if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    $emails[$addr] = $addr;
                }
            }
            return $emails;
        }

        if ($trigger->recipient_mode === 'admins') {
            $admins = User::where('role', 'admin')->where('active', 1)->get();
            foreach ($admins as $u) {
                if (!empty($u->email)) {
                    $emails[$u->email] = trim($u->first_name . ' ' . $u->last_name) ?: $u->email;
                }
            }
            return $emails;
        }

        $projectQuery = Project::with('owner');
        if ($trigger->project_id) {
            $projectQuery->where('id', $trigger->project_id);
        }
        if ($trigger->department_id) {
            $projectQuery->where('department_id', $trigger->department_id);
        }
        foreach ($projectQuery->get() as $p) {
            if ($p->owner && !empty($p->owner->email)) {
                $emails[$p->owner->email] = trim($p->owner->first_name . ' ' . $p->owner->last_name) ?: $p->owner->email;
            }
        }

        if ($trigger->recipient_mode === 'owners_and_assignees' && $tasks !== null) {
            foreach ($tasks as $t) {
                foreach ($t->allAssignees() as $a) {
                    if (!empty($a->email)) {
                        $emails[$a->email] = trim($a->first_name . ' ' . $a->last_name) ?: $a->email;
                    }
                }
            }
        }

        if (!empty($trigger->recipient_emails)) {
            foreach (explode(',', $trigger->recipient_emails) as $raw) {
                $addr = trim($raw);
                if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    $emails[$addr] = $addr;
                }
            }
        }

        return $emails;
    }

    public function executeTrigger(ProjectReportTrigger $trigger): string
    {
        $filters = array_filter([
            'project_id'    => $trigger->project_id,
            'department_id' => $trigger->department_id,
        ]);

        if ($trigger->trigger_type === 'status_digest') {
            $data = $this->buildDashboardData($filters);
            $recipients = $this->resolveTriggerRecipients($trigger, $data['tasks']);
            $html = $this->buildReportHtml($data, $filters, $trigger->name);
            $sent = 0;
            foreach ($recipients as $email => $name) {
                if ($this->sendEmail($email, $name, "[Project Status] {$trigger->name}", $html)) {
                    $sent++;
                }
            }
            $status = "Sent digest to {$sent} recipient(s).";
            $trigger->update(['last_run_at' => Carbon::now(), 'last_status' => $status]);
            return $status;
        }

        $taskQuery = ProjectTask::with(['project.owner', 'assignee', 'assignees', 'creator'])
            ->where('status', '!=', 'completed');

        if ($trigger->project_id) {
            $taskQuery->where('project_id', $trigger->project_id);
        } elseif ($trigger->department_id) {
            $taskQuery->whereHas('project', fn ($q) => $q->where('department_id', $trigger->department_id));
        }

        $days = max(1, (int) $trigger->days_threshold);
        if ($trigger->trigger_type === 'overdue_alert') {
            $taskQuery->whereNotNull('end_date')->whereDate('end_date', '<', Carbon::today());
            $label = 'Overdue Task Alert';
        } elseif ($trigger->trigger_type === 'due_soon') {
            $taskQuery->whereNotNull('end_date')
                ->whereDate('end_date', '>=', Carbon::today())
                ->whereDate('end_date', '<=', Carbon::today()->addDays($days));
            $label = "Task Due Within {$days} Day(s)";
        } else {
            // stale_task
            $taskQuery->where('updated_at', '<', Carbon::now()->subDays($days));
            $label = "Stale Task (No Update for {$days}+ Days)";
        }

        $matchingTasks = $taskQuery->get();
        if ($matchingTasks->isEmpty()) {
            $status = "No matching tasks for {$label}.";
            $trigger->update(['last_run_at' => Carbon::now(), 'last_status' => $status]);
            return $status;
        }

        $notified = 0;
        foreach ($matchingTasks as $task) {
            $targetUsers = $task->allAssignees();
            if ($task->project && $task->project->owner) {
                $targetUsers = $targetUsers->push($task->project->owner)->unique('id');
            }
            foreach ($targetUsers as $user) {
                ProjectNotification::create([
                    'user_id' => $user->id,
                    'task_id' => $task->id,
                    'type'    => 'trigger',
                    'message' => "[{$label}] {$task->task_code}: {$task->title}",
                ]);
                if (!empty($user->email)) {
                    $name = trim($user->first_name . ' ' . $user->last_name) ?: $user->email;
                    $url = route('projects.tasks.show', $task->id);
                    $body = "<p>Hello " . e($name) . ",</p>"
                        . "<p>Trigger <strong>" . e($trigger->name) . "</strong> ({$label}) matched task:</p>"
                        . "<ul>"
                        . "<li><strong>Project:</strong> " . e($task->project ? $task->project->name : '-') . "</li>"
                        . "<li><strong>Task:</strong> " . e($task->task_code . ' — ' . $task->title) . "</li>"
                        . "<li><strong>Status:</strong> " . e(ucwords(str_replace('_', ' ', $task->status))) . "</li>"
                        . "<li><strong>Due Date:</strong> " . ($task->end_date ? $task->end_date->format('d M Y') : 'N/A') . "</li>"
                        . "</ul>"
                        . "<p><a href=\"" . e($url) . "\">Open Task</a></p>";
                    $this->sendEmail($user->email, $name, "[{$label}] {$task->task_code}: {$task->title}", $body);
                }
                $notified++;
            }
        }

        $status = "Matched {$matchingTasks->count()} task(s), sent {$notified} alert(s).";
        $trigger->update(['last_run_at' => Carbon::now(), 'last_status' => $status]);
        return $status;
    }

    public function processTaskCommentReminders(): int
    {
        $utcNow = Carbon::now('UTC');
        $tasks = ProjectTask::with(['project', 'assignee.workShift', 'assignees.workShift', 'comments'])
            ->where('comment_reminder_enabled', true)
            ->where('status', '!=', 'completed')
            ->get();

        $sentCount = 0;

        foreach ($tasks as $task) {
            $assignees = $task->allAssignees();
            if ($assignees->isEmpty()) {
                continue;
            }

            $taskSent = false;
            foreach ($assignees as $user) {
                $shift = $user->workShift;
                $tz = $shift ? ($shift->timezone ?: 'UTC') : 'UTC';
                $localNow = $utcNow->copy()->setTimezone($tz);

                $isWorkingDay = $shift ? $shift->isWorkingDay($localNow) : $localNow->isWeekday();
                if (!$isWorkingDay) {
                    continue;
                }

                if ($task->comment_reminder_mode === 'before_shift_end') {
                    $mins = max(5, (int) ($task->comment_reminder_minutes ?: 60));
                    $inWindow = $shift
                        ? $shift->isInBeforeEndWindow($mins, $utcNow)
                        : $localNow->betweenIncluded(
                            $localNow->copy()->setTime(18, 0)->subMinutes($mins),
                            $localNow->copy()->setTime(18, 0)
                        );
                    if (!$inWindow) {
                        continue;
                    }

                    // Do not send more than once per working day
                    if ($task->last_comment_reminder_at && $task->last_comment_reminder_at->copy()->setTimezone($tz)->isSameDay($localNow)) {
                        continue;
                    }

                    // Skip if this user already posted a comment today
                    $commentedToday = $task->comments->contains(function ($c) use ($user, $tz, $localNow) {
                        return (int) $c->user_id === (int) $user->id
                            && $c->created_at->copy()->setTimezone($tz)->isSameDay($localNow);
                    });
                    if ($commentedToday) {
                        continue;
                    }
                } else {
                    $inShift = $shift
                        ? $shift->isWithinShift($utcNow)
                        : $localNow->betweenIncluded(
                            $localNow->copy()->setTime(9, 0),
                            $localNow->copy()->setTime(18, 0)
                        );
                    if (!$inShift) {
                        continue;
                    }

                    $hours = max(1, (int) ($task->comment_reminder_hours ?: 4));
                    $cutoff = $utcNow->copy()->subHours($hours);
                    if ($task->last_comment_reminder_at && $task->last_comment_reminder_at->gt($cutoff)) {
                        continue;
                    }
                    $recentComment = $task->comments
                        ->where('user_id', $user->id)
                        ->first(fn ($c) => $c->created_at->gt($cutoff));
                    if ($recentComment) {
                        continue;
                    }
                }

                $projectName = $task->project ? $task->project->name : 'Project';
                ProjectNotification::create([
                    'user_id' => $user->id,
                    'task_id' => $task->id,
                    'type'    => 'comment_reminder',
                    'message' => "Reminder: Please post a status comment on \"{$task->title}\" ({$task->progress}% Done)",
                ]);

                if (!empty($user->email)) {
                    $name = trim($user->first_name . ' ' . $user->last_name) ?: $user->email;
                    $url = route('projects.tasks.show', $task->id);
                    $body = "<p>Hello " . e($name) . ",</p>"
                        . "<p>This is a reminder to post your latest status comment and completion percentage on task <strong>" . e($task->task_code . ' — ' . $task->title) . "</strong> (Project: " . e($projectName) . ").</p>"
                        . "<p>Current Progress: <strong>{$task->progress}% Done</strong> (" . $task->pendingPercentage() . "% Pending)</p>"
                        . "<p><a href=\"" . e($url) . "\">Open Task &amp; Post Status Comment</a></p>";
                    $this->sendEmail($user->email, $name, "[{$projectName}] Status Update Reminder: {$task->title}", $body);
                }

                $sentCount++;
                $taskSent = true;
            }

            if ($taskSent) {
                $task->update(['last_comment_reminder_at' => $utcNow]);
            }
        }

        return $sentCount;
    }

    public function sendEmail(string $toEmail, string $toName, string $subject, string $body): bool
    {
        try {
            $mail = new PhpMailController();
            $from = $mail->mailfrom('1', '0');
            if (!$from) {
                return false;
            }
            $mail->sendmail(
                $from,
                ['name' => $toName, 'email' => $toEmail],
                ['subject' => $subject, 'body' => $body, 'scenario' => ''],
                []
            );
            return true;
        } catch (\Throwable $e) {
            Log::warning('Project report/trigger email failed: ' . $e->getMessage());
            return false;
        }
    }
}
