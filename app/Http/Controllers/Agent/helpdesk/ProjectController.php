<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Project\Project;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
    }

    public function index(Request $request)
    {
        $statusFilter = $request->get('status');

        $query = Project::with(['owner', 'department', 'tasks'])
            ->orderByDesc('created_at');

        if ($statusFilter && in_array($statusFilter, ['active', 'on_hold', 'completed', 'archived'], true)) {
            $query->where('status', $statusFilter);
        }

        $projects = $query->get();

        return view('themes.default1.agent.helpdesk.projects.index', compact('projects', 'statusFilter'));
    }

    public function create()
    {
        $agents = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();
        $nextCode = $this->generateUniqueProjectCode();

        return view('themes.default1.agent.helpdesk.projects.create', compact('agents', 'departments', 'nextCode'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'description'   => 'nullable|string',
            'status'        => 'required|in:active,on_hold,completed,archived',
            'owner_id'      => 'nullable|exists:users,id',
            'department_id' => 'nullable|exists:department,id',
            'start_date'    => 'nullable|date',
            'end_date'      => 'nullable|date|after_or_equal:start_date',
        ]);

        $data['owner_id'] = $data['owner_id'] ?? Auth::id();
        $data['code'] = $this->generateUniqueProjectCode();

        $project = Project::create($data);

        return redirect()->route('projects.show', $project->id)
            ->with('success', "Project {$project->code} created successfully.");
    }

    private function generateUniqueProjectCode(): string
    {
        $num = (Project::max('id') ?? 0) + 1;
        do {
            $code = 'PRJ-' . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
            $num++;
        } while (Project::where('code', $code)->exists());

        return $code;
    }

    public function show(Request $request, int $id)
    {
        $project = Project::with(['owner', 'department'])->findOrFail($id);

        $taskQuery = $project->tasks()->with(['assignee', 'assignees', 'creator', 'comments'])->orderByDesc('created_at');
        if ($request->filled('task_status')) {
            $taskQuery->where('status', $request->get('task_status'));
        }
        if ($request->filled('assigned_to')) {
            $filterUserId = (int) $request->get('assigned_to');
            $taskQuery->where(function ($q) use ($filterUserId) {
                $q->where('assigned_to', $filterUserId)
                  ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $filterUserId));
            });
        }
        $tasks = $taskQuery->get();

        $agentsQuery = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name');
        if (!empty($project->department_id)) {
            $agentsQuery->where('primary_dpt', $project->department_id);
        }
        $agents = $agentsQuery->get();
        $nextTaskCode = ProjectTaskController::generateUniqueTaskCode($project);

        return view('themes.default1.agent.helpdesk.projects.show', compact('project', 'tasks', 'agents', 'nextTaskCode'));
    }

    public function edit(int $id)
    {
        $project = Project::findOrFail($id);
        $agents = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();

        return view('themes.default1.agent.helpdesk.projects.edit', compact('project', 'agents', 'departments'));
    }

    public function update(Request $request, int $id)
    {
        $project = Project::findOrFail($id);

        $data = $request->validate([
            'name'          => 'required|string|max:255',
            'description'   => 'nullable|string',
            'status'        => 'required|in:active,on_hold,completed,archived',
            'owner_id'      => 'required|exists:users,id',
            'department_id' => 'nullable|exists:department,id',
            'start_date'    => 'nullable|date',
            'end_date'      => 'nullable|date|after_or_equal:start_date',
        ]);

        $project->update($data);

        return redirect()->route('projects.show', $project->id)
            ->with('success', 'Project updated successfully.');
    }

    public function destroy(int $id)
    {
        $project = Project::findOrFail($id);
        if ((int) $project->owner_id !== (int) Auth::id()) {
            return redirect()->back()->with('error', 'Only the project owner can delete this project.');
        }

        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Project deleted successfully.');
    }
}
