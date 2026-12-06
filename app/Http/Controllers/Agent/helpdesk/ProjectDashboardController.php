<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Project\Project;
use App\Services\ProjectReportService;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
        $this->middleware(function ($request, $next) {
            if (!Auth::user()?->isProjectAdmin()) {
                return redirect()->route('projects.index')
                    ->with('error', 'Only Project Admins can access the Project Dashboard and Reports.');
            }

            return $next($request);
        });
    }

    public function index(Request $request, ProjectReportService $service)
    {
        $filters = $this->extractFilters($request);
        $data = $service->buildDashboardData($filters);

        $allProjects = Project::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $agents = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name')
            ->get();

        return view('themes.default1.agent.helpdesk.projects.dashboard', array_merge($data, [
            'filters'     => $filters,
            'allProjects' => $allProjects,
            'departments' => $departments,
            'agents'      => $agents,
        ]));
    }

    public function exportCsv(Request $request, ProjectReportService $service)
    {
        $filters = $this->extractFilters($request);
        $data = $service->buildDashboardData($filters);
        $filename = 'project-task-report-' . Carbon::now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['PROJECT-WISE SUMMARY']);
            fputcsv($out, ['Project Code', 'Project Name', 'Department', 'Owner', 'Status', 'Health', 'Total Tasks', 'Open (To Do)', 'Running', 'Closed', 'Overdue', 'Completion %']);

            foreach ($data['projectBreakdown'] as $row) {
                $p = $row['project'];
                fputcsv($out, [
                    $p->code,
                    $p->name,
                    $p->department ? $p->department->name : '-',
                    $p->owner ? trim($p->owner->first_name . ' ' . $p->owner->last_name) : '-',
                    ucwords(str_replace('_', ' ', $p->status)),
                    $row['health'],
                    $row['total'],
                    $row['open'],
                    $row['running'],
                    $row['closed'],
                    $row['overdue'],
                    $row['pct'] . '%',
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['DETAILED TASK LIST']);
            fputcsv($out, ['Task Code', 'Project Code', 'Project Name', 'Task Title', 'Assigned To', 'Priority', 'Status', 'Start Date', 'End Date', 'Duration (Days)', 'Overdue']);

            foreach ($data['tasks'] as $task) {
                $assigneeNames = $task->allAssignees()
                    ->map(fn ($u) => trim($u->first_name . ' ' . $u->last_name))
                    ->implode(', ');
                fputcsv($out, [
                    $task->task_code ?: ('T-' . $task->id),
                    $task->project ? $task->project->code : '-',
                    $task->project ? $task->project->name : '-',
                    $task->title,
                    $assigneeNames ?: 'Unassigned',
                    ucfirst($task->priority),
                    ucwords(str_replace('_', ' ', $task->status)),
                    $task->start_date ? $task->start_date->format('Y-m-d') : '',
                    $task->end_date ? $task->end_date->format('Y-m-d') : '',
                    $task->duration_days ?: '',
                    $task->isOverdue() ? 'Yes' : 'No',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function sendReport(Request $request, ProjectReportService $service)
    {
        $filters = $this->extractFilters($request);
        $data = $service->buildDashboardData($filters);

        $mode = $request->input('recipient_mode', 'me');
        $recipients = [];

        if ($mode === 'me') {
            $me = Auth::user();
            if ($me && !empty($me->email)) {
                $recipients[$me->email] = trim($me->first_name . ' ' . $me->last_name) ?: $me->email;
            }
        } elseif ($mode === 'project_owners') {
            foreach ($data['projects'] as $p) {
                if ($p->owner && !empty($p->owner->email)) {
                    $recipients[$p->owner->email] = trim($p->owner->first_name . ' ' . $p->owner->last_name) ?: $p->owner->email;
                }
            }
        } elseif ($mode === 'admins') {
            foreach (User::where('role', 'admin')->where('active', 1)->get() as $u) {
                if (!empty($u->email)) {
                    $recipients[$u->email] = trim($u->first_name . ' ' . $u->last_name) ?: $u->email;
                }
            }
        } elseif ($mode === 'owners_and_assignees') {
            foreach ($data['projects'] as $p) {
                if ($p->owner && !empty($p->owner->email)) {
                    $recipients[$p->owner->email] = trim($p->owner->first_name . ' ' . $p->owner->last_name) ?: $p->owner->email;
                }
            }
            foreach ($data['tasks'] as $t) {
                foreach ($t->allAssignees() as $a) {
                    if (!empty($a->email)) {
                        $recipients[$a->email] = trim($a->first_name . ' ' . $a->last_name) ?: $a->email;
                    }
                }
            }
        }

        if (!empty($request->input('custom_emails'))) {
            foreach (explode(',', (string) $request->input('custom_emails')) as $raw) {
                $addr = trim($raw);
                if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    $recipients[$addr] = $addr;
                }
            }
        }

        if (empty($recipients)) {
            return redirect()->back()->with('error', 'No valid recipient email addresses found for the selected option.');
        }

        $html = $service->buildReportHtml($data, $filters, 'Project & Task Status Report');
        $subject = 'Project & Task Status Report (' . Carbon::now()->format('d M Y') . ')';
        $sent = 0;

        foreach ($recipients as $email => $name) {
            if ($service->sendEmail($email, $name, $subject, $html)) {
                $sent++;
            }
        }

        if ($sent === 0) {
            return redirect()->back()->with('error', 'Report email could not be sent. Please check outgoing mail settings in Admin Panel.');
        }

        return redirect()->back()->with('success', "Project & Task status report sent to {$sent} recipient(s).");
    }

    private function extractFilters(Request $request): array
    {
        return [
            'department_id'  => $request->get('department_id'),
            'project_id'     => $request->get('project_id'),
            'project_status' => $request->get('project_status'),
            'task_status'    => $request->get('task_status'),
            'priority'       => $request->get('priority'),
            'assigned_to'    => $request->get('assigned_to'),
            'date_from'      => $request->get('date_from'),
            'date_to'        => $request->get('date_to'),
            'overdue_only'   => $request->boolean('overdue_only'),
        ];
    }
}
