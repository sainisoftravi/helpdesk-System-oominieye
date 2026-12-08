<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Project\Project;
use App\Model\helpdesk\Project\ProjectNotification;
use App\Model\helpdesk\Project\ProjectTask;
use App\Services\ProjectReportService;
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
        $user = Auth::user();
        $isProjectAdmin = $user && $user->isProjectAdmin();

        $query = Project::with(['owner', 'owners', 'department', 'tasks'])
            ->visibleToUser($user)
            ->orderBy('code')
            ->orderBy('id');

        if ($statusFilter && in_array($statusFilter, ['active', 'on_hold', 'completed', 'archived'], true)) {
            $query->where('status', $statusFilter);
        }

        $projects = $statusFilter === 'deleted' ? collect() : $query->get();

        $deletedProjectsAll = Project::onlyTrashed()
            ->with(['owner', 'owners', 'department', 'deletedByUser'])
            ->orderByDesc('deleted_at')
            ->get();

        if (!$isProjectAdmin && $user) {
            $deletedProjectsAll = $deletedProjectsAll->filter(fn (Project $p) => $p->isOwner((int) $user->id))->values();
        }

        $deletedProjectsCount = $deletedProjectsAll->count();
        $deletedProjects = $statusFilter === 'deleted' ? $deletedProjectsAll : collect();
        $retentionDays = ProjectTrashController::getRetentionDays();

        return view('themes.default1.agent.helpdesk.projects.index', compact(
            'projects',
            'statusFilter',
            'deletedProjects',
            'deletedProjectsCount',
            'retentionDays'
        ));
    }

    public function create()
    {
        if (!Auth::user()?->isProjectAdmin()) {
            return redirect()->route('projects.index')
                ->with('error', 'Only Project Admins can create new projects.');
        }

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
        if (!Auth::user()?->isProjectAdmin()) {
            return redirect()->route('projects.index')
                ->with('error', 'Only Project Admins can create new projects.');
        }

        $data = $request->validate([
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string',
            'status'             => 'required|in:active,on_hold,completed,archived',
            'owner_id'           => 'nullable|exists:users,id',
            'owner_ids'          => 'nullable|array',
            'owner_ids.*'        => 'exists:users,id',
            'task_creator_ids'   => 'nullable|array',
            'task_creator_ids.*' => 'exists:users,id',
            'department_id'      => 'nullable|exists:department,id',
            'start_date'         => 'nullable|date',
            'end_date'           => 'nullable|date|after_or_equal:start_date',
        ]);

        $ownerIds = collect($request->input('owner_ids', []))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        if (empty($ownerIds)) {
            $fallback = $data['owner_id'] ?? Auth::id();
            $ownerIds = $fallback ? [(int) $fallback] : [];
        }

        $data['owner_id'] = $ownerIds[0] ?? Auth::id();
        $data['code'] = $this->generateUniqueProjectCode();

        $project = Project::create($data);
        $project->owners()->sync($ownerIds);
        $taskCreatorIds = collect($request->input('task_creator_ids', []))
            ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $project->taskCreators()->sync($taskCreatorIds);
        $this->notifyProjectCreated($project);

        return redirect()->route('projects.show', $project->id)
            ->with('success', "Project {$project->code} created successfully.");
    }

    private function generateUniqueProjectCode(): string
    {
        $num = (Project::withTrashed()->max('id') ?? 0) + 1;
        do {
            $code = 'PRJ-' . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
            $num++;
        } while (Project::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    public function show(Request $request, int $id)
    {
        $project = Project::with(['owner', 'owners', 'taskCreators', 'department'])->findOrFail($id);
        $currentUser = Auth::user();
        if (!$project->isVisibleToUser($currentUser)) {
            return redirect()->route('projects.index')
                ->with('error', 'You only have access to projects assigned to you.');
        }

        $taskQuery = $project->tasks()->with(['assignee', 'assignees', 'owners', 'creator', 'comments', 'attachments'])->orderBy('id');
        if (!$currentUser->isProjectAdmin() && !$project->isOwner((int) $currentUser->id)) {
            $uid = (int) $currentUser->id;
            $taskQuery->where(function ($tq) use ($uid) {
                $tq->where('assigned_to', $uid)
                   ->orWhere('created_by', $uid)
                   ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $uid))
                   ->orWhereHas('owners', fn ($owq) => $owq->where('users.id', $uid));
            });
        }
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
        $allAgents = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name')
            ->get();
        $nextTaskCode = ProjectTaskController::generateUniqueTaskCode($project);
        $viewMode = in_array($request->get('view'), ['board', 'deleted'], true) ? $request->get('view') : 'list';

        $deletedTasks = $project->tasks()
            ->onlyTrashed()
            ->with(['owners', 'creator', 'deletedByUser'])
            ->orderByDesc('deleted_at')
            ->get();

        if (!$currentUser->isProjectAdmin() && !$project->isOwner((int) $currentUser->id)) {
            $uid = (int) $currentUser->id;
            $deletedTasks = $deletedTasks->filter(fn (ProjectTask $t) => $t->isOwner($uid))->values();
        }
        $deletedTasksCount = $deletedTasks->count();
        $retentionDays = ProjectTrashController::getRetentionDays();

        return view('themes.default1.agent.helpdesk.projects.show', compact(
            'project',
            'tasks',
            'agents',
            'allAgents',
            'nextTaskCode',
            'viewMode',
            'deletedTasks',
            'deletedTasksCount',
            'retentionDays'
        ));
    }

    public function edit(int $id)
    {
        $project = Project::with(['owners', 'taskCreators'])->findOrFail($id);
        $agents = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name')
            ->get();
        $departments = Department::orderBy('name')->get();

        return view('themes.default1.agent.helpdesk.projects.edit', compact('project', 'agents', 'departments'));
    }

    public function update(Request $request, int $id)
    {
        $project = Project::with('owners')->findOrFail($id);
        $previousStatus = $project->status;

        $data = $request->validate([
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string',
            'status'             => 'required|in:active,on_hold,completed,archived',
            'owner_id'           => 'nullable|exists:users,id',
            'owner_ids'          => 'nullable|array',
            'owner_ids.*'        => 'exists:users,id',
            'task_creator_ids'   => 'nullable|array',
            'task_creator_ids.*' => 'exists:users,id',
            'department_id'      => 'nullable|exists:department,id',
            'start_date'         => 'nullable|date',
            'end_date'           => 'nullable|date|after_or_equal:start_date',
        ]);

        $ownerIds = collect($request->input('owner_ids', []))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        if (empty($ownerIds)) {
            $fallback = $data['owner_id'] ?? $project->owner_id ?? Auth::id();
            $ownerIds = $fallback ? [(int) $fallback] : [];
        }
        $data['owner_id'] = $ownerIds[0] ?? $project->owner_id;

        $project->update($data);
        $project->owners()->sync($ownerIds);
        $taskCreatorIds = collect($request->input('task_creator_ids', []))
            ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $project->taskCreators()->sync($taskCreatorIds);

        if ($previousStatus !== $project->status) {
            $this->notifyProjectStatusChanged($project, $previousStatus);
        }

        return redirect()->route('projects.show', $project->id)
            ->with('success', 'Project updated successfully.');
    }

    public function destroy(int $id)
    {
        $project = Project::with('owners')->findOrFail($id);
        if (!$project->isOwner((int) Auth::id())) {
            return redirect()->back()->with('error', 'Only the project owner can delete this project.');
        }

        $project->deleted_by = Auth::id();
        $project->save();
        $project->tasks()->update(['deleted_by' => Auth::id()]);
        $project->tasks()->delete();
        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Project moved to Trash. You can restore it from Trash.');
    }

    private function notifyProjectCreated(Project $project): void
    {
        $project->loadMissing(['owner', 'department']);
        $actor = Auth::user();
        $actorName = $actor ? trim($actor->first_name . ' ' . $actor->last_name) : 'System';

        $adminIds = User::where('project_role', 'project_admin')->where('active', 1)->pluck('id');
        $recipientIds = collect($project->getOwnerIds())
            ->merge($adminIds)
            ->filter()
            ->unique()
            ->reject(fn ($uid) => (int) $uid === (int) Auth::id());

        $mailer = app(ProjectReportService::class);
        $projectUrl = route('projects.show', $project->id);
        $statusLabel = ucwords(str_replace('_', ' ', $project->status));
        $deptName = $project->department ? $project->department->name : '-';
        $ownerName = $project->owner ? trim($project->owner->first_name . ' ' . $project->owner->last_name) : '-';

        foreach ($recipientIds as $uid) {
            $user = User::find($uid);
            if (!$user) {
                continue;
            }

            ProjectNotification::create([
                'user_id' => $user->id,
                'task_id' => null,
                'type'    => 'project_created',
                'message' => "{$actorName} created project \"{$project->code} - {$project->name}\"",
            ]);

            if (!empty($user->email)) {
                $name = trim($user->first_name . ' ' . $user->last_name) ?: $user->email;
                $body = "<p>Hello " . e($name) . ",</p>"
                    . "<p><strong>" . e($actorName) . "</strong> created a new project:</p>"
                    . "<ul>"
                    . "<li><strong>Project:</strong> " . e($project->code . ' — ' . $project->name) . "</li>"
                    . "<li><strong>Owner:</strong> " . e($ownerName) . "</li>"
                    . "<li><strong>Department:</strong> " . e($deptName) . "</li>"
                    . "<li><strong>Status:</strong> " . e($statusLabel) . "</li>"
                    . "</ul>"
                    . "<p><a href=\"" . e($projectUrl) . "\">Open Project</a></p>";
                $mailer->sendEmail($user->email, $name, "[New Project] {$project->code}: {$project->name}", $body);
            }
        }
    }

    private function notifyProjectStatusChanged(Project $project, string $previousStatus): void
    {
        $project->loadMissing(['owner', 'tasks.assignees', 'tasks.owners']);
        $actor = Auth::user();
        $actorName = $actor ? trim($actor->first_name . ' ' . $actor->last_name) : 'System';

        $recipientIds = collect($project->getOwnerIds())
            ->merge(User::where('project_role', 'project_admin')->where('active', 1)->pluck('id'));

        foreach ($project->tasks as $t) {
            $recipientIds = $recipientIds
                ->merge($t->getAssigneeIds())
                ->merge($t->getOwnerIds());
        }

        $recipientIds = $recipientIds
            ->filter()
            ->unique()
            ->reject(fn ($uid) => (int) $uid === (int) Auth::id());

        $mailer = app(ProjectReportService::class);
        $projectUrl = route('projects.show', $project->id);
        $oldLabel = ucwords(str_replace('_', ' ', $previousStatus));
        $newLabel = ucwords(str_replace('_', ' ', $project->status));

        foreach ($recipientIds as $uid) {
            $user = User::find($uid);
            if (!$user) {
                continue;
            }

            ProjectNotification::create([
                'user_id' => $user->id,
                'task_id' => null,
                'type'    => 'project_status',
                'message' => "Project \"{$project->code} - {$project->name}\" status changed: {$oldLabel} → {$newLabel}",
            ]);

            if (!empty($user->email)) {
                $name = trim($user->first_name . ' ' . $user->last_name) ?: $user->email;
                $body = "<p>Hello " . e($name) . ",</p>"
                    . "<p><strong>" . e($actorName) . "</strong> updated the status of project <strong>" . e($project->code . ' — ' . $project->name) . "</strong>:</p>"
                    . "<p><strong>{$oldLabel}</strong> &rarr; <strong>{$newLabel}</strong></p>"
                    . "<p><a href=\"" . e($projectUrl) . "\">Open Project</a></p>";
                $mailer->sendEmail($user->email, $name, "[{$project->code}] Project Status Changed: {$newLabel}", $body);
            }
        }
    }
}
