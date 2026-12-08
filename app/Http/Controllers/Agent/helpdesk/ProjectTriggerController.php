<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Project\Project;
use App\Model\helpdesk\Project\ProjectReportTrigger;
use App\Services\ProjectReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectTriggerController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if (!$user || (!$user->isProjectAdmin() && $user->role !== 'admin')) {
                return redirect()->route('projects.index')
                    ->with('error', 'Only Admins or Project Admins can manage Project Settings & Triggers.');
            }

            return $next($request);
        });
    }

    public function index()
    {
        return $this->adminIndex();
    }

    public function adminIndex()
    {
        $triggers = ProjectReportTrigger::with(['project', 'department', 'creator'])
            ->orderByDesc('created_at')
            ->get();
        $projects = Project::orderBy('code')->orderBy('id')->get();
        $departments = Department::orderBy('name')->get();
        $retentionDays = ProjectTrashController::getRetentionDays();

        return view('themes.default1.admin.helpdesk.project-management', compact('triggers', 'projects', 'departments', 'retentionDays'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'trigger_type'     => 'required|in:status_digest,overdue_alert,due_soon,stale_task',
            'frequency'        => 'required|in:daily,weekly,monthly',
            'run_time'         => 'required|string|max:10',
            'day_of_week'      => 'nullable|integer|min:0|max:6',
            'day_of_month'     => 'nullable|integer|min:1|max:28',
            'project_id'       => 'nullable|exists:projects,id',
            'department_id'    => 'nullable|exists:department,id',
            'days_threshold'   => 'nullable|integer|min:1|max:365',
            'recipient_mode'   => 'required|in:owners_and_assignees,project_owners,admins,custom',
            'recipient_emails' => 'nullable|string|max:2000',
        ]);

        $data['days_threshold'] = $data['days_threshold'] ?? 2;
        $data['is_active'] = true;
        $data['created_by'] = Auth::id();

        ProjectReportTrigger::create($data);

        return redirect()->back()
            ->with('success', 'Automated trigger created successfully.');
    }

    public function toggle(int $id)
    {
        $trigger = ProjectReportTrigger::findOrFail($id);
        $trigger->is_active = !$trigger->is_active;
        $trigger->save();

        return redirect()->back()->with('success', 'Trigger ' . ($trigger->is_active ? 'enabled' : 'disabled') . '.');
    }

    public function runNow(int $id, ProjectReportService $service)
    {
        $trigger = ProjectReportTrigger::findOrFail($id);
        $result = $service->executeTrigger($trigger);

        return redirect()->back()->with('success', "Trigger executed: {$result}");
    }

    public function destroy(int $id)
    {
        $trigger = ProjectReportTrigger::findOrFail($id);
        $trigger->delete();

        return redirect()->back()->with('success', 'Trigger deleted.');
    }
}
