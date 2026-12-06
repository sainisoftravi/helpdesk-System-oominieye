<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Common\PhpMailController;
use App\Http\Controllers\Controller;
use App\Model\helpdesk\Project\Project;
use App\Model\helpdesk\Project\ProjectNotification;
use App\Model\helpdesk\Project\ProjectTask;
use App\Model\helpdesk\Project\ProjectTaskComment;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProjectTaskController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
    }

    public function store(Request $request, int $projectId)
    {
        $project = Project::findOrFail($projectId);

        $data = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'assigned_to'    => 'nullable|exists:users,id',
            'start_date'     => 'nullable|date',
            'end_date'       => 'nullable|date|after_or_equal:start_date',
            'duration_days'  => 'nullable|integer|min:1|max:3650',
            'duration_hours' => 'nullable|numeric|min:0|max:10000',
            'status'         => 'required|in:todo,in_progress,review,completed',
            'priority'       => 'required|in:low,medium,high,urgent',
        ]);

        $data['project_id'] = $project->id;
        $data['created_by'] = Auth::id();
        $data['task_code'] = self::generateUniqueTaskCode($project);
        $data['progress'] = $data['status'] === 'completed' ? 100 : ($data['status'] === 'in_progress' ? 50 : 0);

        if (empty($data['duration_days'])) {
            $data['duration_days'] = ProjectTask::calculateDurationDays(
                $data['start_date'] ?? null,
                $data['end_date'] ?? null
            );
        }

        $task = ProjectTask::create($data);

        if (!empty($task->assigned_to)) {
            $this->notifyAssignment($task);
        }

        return redirect()->route('projects.show', $project->id)
            ->with('success', "Task {$task->task_code} created successfully.");
    }

    public static function generateUniqueTaskCode(Project $project): string
    {
        $prefix = $project->code ?: ('PRJ-' . $project->id);
        $num = $project->tasks()->count() + 1;
        do {
            $code = $prefix . '-T' . str_pad((string) $num, 2, '0', STR_PAD_LEFT);
            $num++;
        } while (ProjectTask::where('task_code', $code)->exists());

        return $code;
    }

    public function show(int $taskId)
    {
        $task = ProjectTask::with(['project', 'assignee', 'creator', 'comments.user'])->findOrFail($taskId);

        ProjectNotification::where('user_id', Auth::id())
            ->where('task_id', $task->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $agentsQuery = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name');
        if ($task->project && !empty($task->project->department_id)) {
            $deptId = $task->project->department_id;
            $assignedId = $task->assigned_to;
            $agentsQuery->where(function ($q) use ($deptId, $assignedId) {
                $q->where('primary_dpt', $deptId);
                if ($assignedId) {
                    $q->orWhere('id', $assignedId);
                }
            });
        }
        $agents = $agentsQuery->get();

        return view('themes.default1.agent.helpdesk.projects.task-show', compact('task', 'agents'));
    }

    public function update(Request $request, int $taskId)
    {
        $task = ProjectTask::findOrFail($taskId);
        $previousAssignee = $task->assigned_to;

        $data = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'assigned_to'    => 'nullable|exists:users,id',
            'start_date'     => 'nullable|date',
            'end_date'       => 'nullable|date|after_or_equal:start_date',
            'duration_days'  => 'nullable|integer|min:1|max:3650',
            'duration_hours' => 'nullable|numeric|min:0|max:10000',
            'status'         => 'required|in:todo,in_progress,review,completed',
            'priority'       => 'required|in:low,medium,high,urgent',
            'progress'       => 'nullable|integer|min:0|max:100',
        ]);

        if (empty($data['duration_days'])) {
            $data['duration_days'] = ProjectTask::calculateDurationDays(
                $data['start_date'] ?? null,
                $data['end_date'] ?? null
            );
        }
        if ($data['status'] === 'completed') {
            $data['progress'] = 100;
        }

        $task->update($data);

        if (!empty($task->assigned_to) && (int) $task->assigned_to !== (int) $previousAssignee) {
            $this->notifyAssignment($task);
        }

        return redirect()->back()->with('success', 'Task updated successfully.');
    }

    public function updateStatus(Request $request, int $taskId)
    {
        $task = ProjectTask::findOrFail($taskId);

        $data = $request->validate([
            'status' => 'required|in:todo,in_progress,review,completed',
        ]);

        $task->status = $data['status'];
        if ($data['status'] === 'completed') {
            $task->progress = 100;
        } elseif ($data['status'] === 'in_progress' && $task->progress === 0) {
            $task->progress = 50;
        } elseif ($data['status'] === 'todo') {
            $task->progress = 0;
        }
        $task->save();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'status' => $task->status]);
        }

        return redirect()->back()->with('success', 'Task status updated.');
    }

    public function storeComment(Request $request, int $taskId)
    {
        $task = ProjectTask::with(['project', 'assignee', 'creator'])->findOrFail($taskId);

        $data = $request->validate([
            'comment' => 'required|string|max:5000',
        ]);

        $comment = ProjectTaskComment::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'comment' => $data['comment'],
        ]);

        $this->notifyComment($task, $comment);

        return redirect()->route('projects.tasks.show', $task->id)
            ->with('success', 'Comment posted and alerts sent.');
    }

    public function destroy(int $taskId)
    {
        $task = ProjectTask::findOrFail($taskId);
        $projectId = $task->project_id;
        $task->delete();

        return redirect()->route('projects.show', $projectId)
            ->with('success', 'Task deleted successfully.');
    }

    public function myTasks()
    {
        $tasks = ProjectTask::with(['project', 'creator'])
            ->where('assigned_to', Auth::id())
            ->orderByRaw("FIELD(status, 'in_progress', 'todo', 'review', 'completed')")
            ->orderBy('end_date')
            ->get();

        $notifications = ProjectNotification::with('task.project')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        return view('themes.default1.agent.helpdesk.projects.my-tasks', compact('tasks', 'notifications'));
    }

    public function markNotificationsRead()
    {
        ProjectNotification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return redirect()->back()->with('success', 'All task notifications marked as read.');
    }

    private function notifyAssignment(ProjectTask $task): void
    {
        $assignee = User::find($task->assigned_to);
        if (!$assignee) {
            return;
        }

        $assigner = Auth::user();
        $assignerName = $assigner ? trim($assigner->first_name . ' ' . $assigner->last_name) : 'System';
        $projectName = $task->project ? $task->project->name : 'Project';
        $taskUrl = route('projects.tasks.show', $task->id);

        $message = "{$assignerName} assigned you task \"{$task->title}\" in {$projectName}";
        ProjectNotification::create([
            'user_id' => $assignee->id,
            'task_id' => $task->id,
            'type'    => 'assigned',
            'message' => $message,
        ]);

        if ((int) $assignee->id === (int) Auth::id() || empty($assignee->email)) {
            return;
        }

        $durationText = $task->duration_days ? "{$task->duration_days} day(s)" : 'N/A';
        $startText = $task->start_date ? $task->start_date->format('Y-m-d') : 'N/A';
        $endText = $task->end_date ? $task->end_date->format('Y-m-d') : 'N/A';

        $body = "<p>Hello " . e($assignee->first_name) . ",</p>"
            . "<p><strong>" . e($assignerName) . "</strong> assigned a new task to you in project <strong>" . e($projectName) . "</strong>:</p>"
            . "<ul>"
            . "<li><strong>Task:</strong> " . e($task->title) . "</li>"
            . "<li><strong>Priority:</strong> " . e(ucfirst($task->priority)) . "</li>"
            . "<li><strong>Start Date:</strong> {$startText}</li>"
            . "<li><strong>End Date:</strong> {$endText}</li>"
            . "<li><strong>Duration:</strong> {$durationText}</li>"
            . "</ul>"
            . ($task->description ? "<p><strong>Description:</strong></p><div>" . $task->description . "</div>" : '')
            . "<p><a href=\"" . e($taskUrl) . "\">Open Task &amp; Comments</a></p>";

        $this->sendProjectEmail(
            $assignee,
            "[{$projectName}] Task Assigned: {$task->title}",
            $body
        );
    }

    private function notifyComment(ProjectTask $task, ProjectTaskComment $comment): void
    {
        $commenter = Auth::user();
        $commenterName = $commenter ? trim($commenter->first_name . ' ' . $commenter->last_name) : 'User';
        $projectName = $task->project ? $task->project->name : 'Project';
        $taskUrl = route('projects.tasks.show', $task->id);

        $recipientIds = collect([$task->created_by, $task->assigned_to])
            ->filter()
            ->unique()
            ->reject(fn ($uid) => (int) $uid === (int) Auth::id());

        foreach ($recipientIds as $recipientId) {
            $recipient = User::find($recipientId);
            if (!$recipient) {
                continue;
            }

            ProjectNotification::create([
                'user_id' => $recipient->id,
                'task_id' => $task->id,
                'type'    => 'comment',
                'message' => "{$commenterName} commented on \"{$task->title}\"",
            ]);

            if (empty($recipient->email)) {
                continue;
            }

            $body = "<p>Hello " . e($recipient->first_name) . ",</p>"
                . "<p><strong>" . e($commenterName) . "</strong> commented on task <strong>" . e($task->title) . "</strong> (Project: " . e($projectName) . "):</p>"
                . "<blockquote style=\"border-left:3px solid #0d6efd;padding-left:10px;\">" . nl2br(e($comment->comment)) . "</blockquote>"
                . "<p><a href=\"" . e($taskUrl) . "\">View Task &amp; Reply</a></p>";

            $this->sendProjectEmail(
                $recipient,
                "[{$projectName}] New Comment on Task: {$task->title}",
                $body
            );
        }
    }

    private function sendProjectEmail(User $recipient, string $subject, string $body): void
    {
        try {
            $mail = new PhpMailController();
            $from = $mail->mailfrom('1', '0');
            if (!$from) {
                return;
            }
            $name = trim($recipient->first_name . ' ' . $recipient->last_name) ?: $recipient->user_name;
            $mail->sendmail(
                $from,
                ['name' => $name, 'email' => $recipient->email],
                ['subject' => $subject, 'body' => $body, 'scenario' => ''],
                []
            );
        } catch (\Throwable $e) {
            Log::warning('Project task notification email failed: ' . $e->getMessage());
        }
    }
}
