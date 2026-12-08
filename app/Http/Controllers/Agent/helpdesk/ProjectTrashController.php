<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Project\Project;
use App\Model\helpdesk\Project\ProjectTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProjectTrashController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
    }

    public function index()
    {
        $user = Auth::user();
        $isProjectAdmin = $user && $user->isProjectAdmin();
        $retentionDays = self::getRetentionDays();

        $deletedProjects = Project::onlyTrashed()
            ->with(['owner', 'owners', 'department', 'deletedByUser'])
            ->orderByDesc('deleted_at')
            ->get();

        if (!$isProjectAdmin) {
            $deletedProjects = $deletedProjects->filter(fn (Project $p) => $p->isOwner((int) $user->id))->values();
        }

        $deletedTasks = ProjectTask::onlyTrashed()
            ->with([
                'project' => fn ($q) => $q->withTrashed(),
                'owners',
                'creator',
                'deletedByUser',
            ])
            ->orderByDesc('deleted_at')
            ->get();

        if (!$isProjectAdmin) {
            $deletedTasks = $deletedTasks->filter(fn (ProjectTask $t) => $t->isOwner((int) $user->id))->values();
        }

        return view('themes.default1.agent.helpdesk.projects.trash', compact(
            'deletedProjects',
            'deletedTasks',
            'retentionDays',
            'isProjectAdmin'
        ));
    }

    public function updateRetention(Request $request)
    {
        $user = Auth::user();
        if (!$user || (!$user->isProjectAdmin() && $user->role !== 'admin')) {
            return redirect()->back()->with('error', 'Only Admins or Project Admins can change retention settings.');
        }

        $data = $request->validate([
            'retention_days' => 'required|integer|min:0|max:3650',
        ]);

        DB::table('project_settings')->updateOrInsert(
            ['setting_key' => 'trash_retention_days'],
            [
                'setting_value' => (string) $data['retention_days'],
                'updated_at'    => now(),
                'created_at'    => now(),
            ]
        );

        $msg = (int) $data['retention_days'] === 0
            ? 'Retention set to Keep Forever (manual permanent delete only).'
            : "Trash retention updated to {$data['retention_days']} day(s).";

        return redirect()->back()->with('success', $msg);
    }

    public function restoreProject(int $id)
    {
        $project = Project::onlyTrashed()->with('owners')->findOrFail($id);
        $user = Auth::user();
        if (!$user || (!$user->isProjectAdmin() && !$project->isOwner((int) $user->id))) {
            return redirect()->back()->with('error', 'Only the Project Owner or Project Admin can restore this project.');
        }

        $project->restore();
        $project->deleted_by = null;
        $project->save();

        ProjectTask::onlyTrashed()
            ->where('project_id', $project->id)
            ->update(['deleted_by' => null]);
        ProjectTask::onlyTrashed()
            ->where('project_id', $project->id)
            ->restore();

        return redirect()->route('projects.trash.index')
            ->with('success', "Project {$project->code} and its tasks restored.");
    }

    public function forceDeleteProject(int $id)
    {
        $project = Project::onlyTrashed()->with('owners')->findOrFail($id);
        $user = Auth::user();
        if (!$user || (!$user->isProjectAdmin() && !$project->isOwner((int) $user->id))) {
            return redirect()->back()->with('error', 'Only the Project Owner or Project Admin can permanently delete this project.');
        }

        ProjectTask::withTrashed()->where('project_id', $project->id)->forceDelete();
        $project->forceDelete();

        return redirect()->route('projects.trash.index')
            ->with('success', 'Project permanently deleted.');
    }

    public function restoreTask(int $id)
    {
        $task = ProjectTask::onlyTrashed()->with('owners')->findOrFail($id);
        $user = Auth::user();
        if (!$user || (!$user->isProjectAdmin() && !$task->isOwner((int) $user->id))) {
            return redirect()->back()->with('error', 'Only the Task Owner or Project Admin can restore this task.');
        }

        $parentProject = Project::withTrashed()->find($task->project_id);
        if ($parentProject && $parentProject->trashed()) {
            $parentProject->restore();
            $parentProject->deleted_by = null;
            $parentProject->save();
        }

        $task->restore();
        $task->deleted_by = null;
        $task->save();

        return redirect()->route('projects.trash.index')
            ->with('success', "Task {$task->task_code} restored.");
    }

    public function forceDeleteTask(int $id)
    {
        $task = ProjectTask::onlyTrashed()->with('owners')->findOrFail($id);
        $user = Auth::user();
        if (!$user || (!$user->isProjectAdmin() && !$task->isOwner((int) $user->id))) {
            return redirect()->back()->with('error', 'Only the Task Owner or Project Admin can permanently delete this task.');
        }

        $task->forceDelete();

        return redirect()->route('projects.trash.index')
            ->with('success', 'Task permanently deleted.');
    }

    public static function getRetentionDays(): int
    {
        $val = DB::table('project_settings')
            ->where('setting_key', 'trash_retention_days')
            ->value('setting_value');

        return $val !== null ? max(0, (int) $val) : 30;
    }
}
