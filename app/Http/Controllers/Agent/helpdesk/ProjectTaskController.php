<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Common\PhpMailController;
use App\Http\Controllers\Controller;
use App\Model\helpdesk\Project\Project;
use App\Model\helpdesk\Project\ProjectNotification;
use App\Model\helpdesk\Project\ProjectTask;
use App\Model\helpdesk\Project\ProjectTaskAttachment;
use App\Model\helpdesk\Project\ProjectTaskComment;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProjectTaskController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
    }

    public function store(Request $request, int $projectId)
    {
        $project = Project::with(['owners', 'taskCreators'])->findOrFail($projectId);
        $currentUser = Auth::user();
        if (!$project->canUserCreateTask($currentUser)) {
            return redirect()->route('projects.show', $project->id)
                ->with('error', 'You do not have permission to create tasks in this project.');
        }

        $isAdminOrProjectOwner = $currentUser->isProjectAdmin() || $project->isOwner((int) $currentUser->id);

        $data = $request->validate([
            'title'                    => 'required|string|max:255',
            'description'              => 'nullable|string',
            'assigned_to'              => 'nullable|array',
            'assigned_to.*'            => 'exists:users,id',
            'owner_ids'                => 'nullable|array',
            'owner_ids.*'              => 'exists:users,id',
            'start_date'               => 'nullable|date',
            'end_date'                 => 'nullable|date|after_or_equal:start_date',
            'duration_input'           => 'nullable|string|max:50',
            'duration_days'            => 'nullable|integer|min:1|max:3650',
            'duration_hours'           => 'nullable|numeric|min:0|max:10000',
            'status'                   => 'required|in:todo,in_progress,review,completed',
            'priority'                 => 'required|in:low,medium,high,urgent',
            'progress'                 => 'nullable|integer|min:0|max:100',
            'comment_reminder_enabled' => 'nullable|boolean',
            'comment_reminder_mode'    => 'nullable|in:before_shift_end,interval_hours',
            'comment_reminder_minutes' => 'nullable|integer|min:5|max:480',
            'comment_reminder_hours'   => 'nullable|integer|min:1|max:72',
            'attachments'              => 'nullable|array',
            'attachments.*'            => 'nullable|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt,zip,log,conf,cfg,json,xml',
        ]);

        if ($isAdminOrProjectOwner) {
            $assigneeIds = collect($request->input('assigned_to', []))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        } else {
            // Project Member creating a task is always self-assigned.
            $assigneeIds = [(int) $currentUser->id];
        }

        $data['assigned_to'] = $assigneeIds[0] ?? null;
        $data['project_id'] = $project->id;
        $data['created_by'] = Auth::id();
        $data['task_code'] = self::generateUniqueTaskCode($project);
        $data['progress'] = $data['status'] === 'completed' ? 100 : (int) ($data['progress'] ?? 0);
        $data['comment_reminder_enabled'] = $request->boolean('comment_reminder_enabled');
        $data['comment_reminder_mode'] = $data['comment_reminder_mode'] ?? 'before_shift_end';
        $data['comment_reminder_minutes'] = $data['comment_reminder_minutes'] ?? 60;
        $data['comment_reminder_hours'] = $data['comment_reminder_hours'] ?? 4;

        $data['start_date'] = !empty($data['start_date']) ? $data['start_date'] : null;
        $data['end_date'] = !empty($data['end_date']) ? $data['end_date'] : null;

        if ($request->filled('duration_input')) {
            $parsed = ProjectTask::parseDurationString($request->input('duration_input'));
            $data['duration_days'] = $parsed['days'];
            $data['duration_hours'] = $parsed['hours'];
        }

        if (!empty($data['start_date']) && empty($data['end_date'])) {
            $data['end_date'] = ProjectTask::calculateEndDateFromDuration(
                $data['start_date'],
                $data['duration_days'] ?? null,
                $data['duration_hours'] ?? null
            );
        } elseif (empty($data['duration_days']) && !empty($data['start_date']) && !empty($data['end_date'])) {
            $data['duration_days'] = ProjectTask::calculateDurationDays(
                $data['start_date'],
                $data['end_date']
            );
        }

        $task = ProjectTask::create($data);
        $task->assignees()->sync($assigneeIds);

        if ($isAdminOrProjectOwner) {
            $ownerIds = collect($request->input('owner_ids', []))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        } else {
            $ownerIds = [];
        }
        if (empty($ownerIds)) {
            $ownerIds = $project->getOwnerIds();
            if (empty($ownerIds) && Auth::id()) {
                $ownerIds = [(int) Auth::id()];
            }
        }
        $task->owners()->sync($ownerIds);
        $this->saveUploadedAttachments($request, $task, null);

        if (!empty($assigneeIds)) {
            $this->notifyAssignment($task, $assigneeIds);
        }

        return redirect()->route('projects.show', $project->id)
            ->with('success', "Task {$task->task_code} created successfully.");
    }

    public static function generateUniqueTaskCode(Project $project): string
    {
        $prefix = $project->code ?: ('PRJ-' . $project->id);
        $num = $project->tasks()->withTrashed()->count() + 1;
        do {
            $code = $prefix . '-T' . str_pad((string) $num, 2, '0', STR_PAD_LEFT);
            $num++;
        } while (ProjectTask::withTrashed()->where('task_code', $code)->exists());

        return $code;
    }

    public function show(int $taskId)
    {
        $task = ProjectTask::with(['project.owner', 'project.owners', 'assignee', 'assignees', 'owners', 'creator', 'comments.user', 'comments.attachments', 'attachments.user'])->findOrFail($taskId);
        if (!$task->isVisibleToUser(Auth::user())) {
            return redirect()->route('projects.index')
                ->with('error', 'You do not have access to this task.');
        }

        ProjectNotification::where('user_id', Auth::id())
            ->where('task_id', $task->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $agentsQuery = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name');
        if ($task->project && !empty($task->project->department_id)) {
            $deptId = $task->project->department_id;
            $assignedIds = $task->getAssigneeIds();
            $agentsQuery->where(function ($q) use ($deptId, $assignedIds) {
                $q->where('primary_dpt', $deptId);
                if (!empty($assignedIds)) {
                    $q->orWhereIn('id', $assignedIds);
                }
            });
        }
        $agents = $agentsQuery->get();
        $allAgents = User::whereIn('role', ['admin', 'agent'])
            ->where('active', 1)
            ->orderBy('first_name')
            ->get();
        $canManageAssignees = $this->canManageAssignees($task);
        $canManageReminder = $canManageAssignees;

        return view('themes.default1.agent.helpdesk.projects.task-show', compact('task', 'agents', 'allAgents', 'canManageAssignees', 'canManageReminder'));
    }

    public function update(Request $request, int $taskId)
    {
        $task = ProjectTask::with(['project.owners', 'assignees', 'owners'])->findOrFail($taskId);
        if (!$task->isVisibleToUser(Auth::user())) {
            return redirect()->route('projects.index')
                ->with('error', 'You do not have access to this task.');
        }
        $previousAssigneeIds = $task->getAssigneeIds();
        $previousStatus = $task->status;
        $previousPriority = $task->priority;
        $previousProgress = (int) $task->progress;
        $canManageAssignees = $this->canManageAssignees($task);

        $data = $request->validate([
            'title'                    => ($canManageAssignees ? 'required' : 'nullable') . '|string|max:255',
            'description'              => 'nullable|string',
            'assigned_to'              => 'nullable|array',
            'assigned_to.*'            => 'exists:users,id',
            'owner_ids'                => 'nullable|array',
            'owner_ids.*'              => 'exists:users,id',
            'start_date'               => 'nullable|date',
            'end_date'                 => $canManageAssignees ? 'nullable|date|after_or_equal:start_date' : 'nullable|date',
            'duration_input'           => 'nullable|string|max:50',
            'duration_days'            => 'nullable|integer|min:1|max:3650',
            'duration_hours'           => 'nullable|numeric|min:0|max:10000',
            'status'                   => 'required|in:todo,in_progress,review,completed',
            'priority'                 => ($canManageAssignees ? 'required' : 'nullable') . '|in:low,medium,high,urgent',
            'progress'                 => 'nullable|integer|min:0|max:100',
            'comment_reminder_enabled' => 'nullable|boolean',
            'comment_reminder_mode'    => 'nullable|in:before_shift_end,interval_hours',
            'comment_reminder_minutes' => 'nullable|integer|min:5|max:480',
            'comment_reminder_hours'   => 'nullable|integer|min:1|max:72',
            'attachments'              => 'nullable|array',
            'attachments.*'            => 'nullable|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt,zip,log,conf,cfg,json,xml',
        ]);

        if (!$canManageAssignees && $request->has('assigned_to')) {
            $submittedIds = collect($request->input('assigned_to', []))
                ->filter()->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            $existingSorted = collect($previousAssigneeIds)->sort()->values()->all();
            if ($submittedIds !== $existingSorted) {
                return redirect()->back()->with('error', 'Only the task owner or an admin can change assigned users.');
            }
        }

        $data['start_date'] = !empty($data['start_date']) ? $data['start_date'] : null;
        $data['end_date'] = !empty($data['end_date']) ? $data['end_date'] : null;

        if ($data['status'] === 'in_progress' && empty($data['start_date']) && $task->start_date === null) {
            $data['start_date'] = Carbon::today()->format('Y-m-d');
        }

        if ($canManageAssignees) {
            if ($request->has('duration_input')) {
                $parsed = ProjectTask::parseDurationString($request->input('duration_input'));
                $data['duration_days'] = $parsed['days'];
                $data['duration_hours'] = $parsed['hours'];
            }
            $effDays = $data['duration_days'] ?? $task->duration_days;
            $effHours = $data['duration_hours'] ?? $task->duration_hours;

            if (!empty($data['start_date']) && empty($data['end_date'])) {
                $data['end_date'] = ProjectTask::calculateEndDateFromDuration($data['start_date'], $effDays, $effHours);
            } elseif (empty($effDays) && !empty($data['start_date']) && !empty($data['end_date'])) {
                $data['duration_days'] = ProjectTask::calculateDurationDays($data['start_date'], $data['end_date']);
            }
        } else {
            unset($data['title'], $data['priority'], $data['description'], $data['duration_days'], $data['duration_hours']);
            if ($task->start_date !== null) {
                // Start Date is already set and locked for non-owner Project Members.
                unset($data['start_date'], $data['end_date']);
            } elseif (!empty($data['start_date'])) {
                $calcEnd = ProjectTask::calculateEndDateFromDuration(
                    $data['start_date'],
                    $task->duration_days,
                    $task->duration_hours
                );
                $data['end_date'] = $calcEnd;
            } else {
                unset($data['end_date']);
            }
        }
        if ($data['status'] === 'completed') {
            $data['progress'] = 100;
        } elseif (isset($data['progress'])) {
            $data['progress'] = (int) $data['progress'];
        } else {
            unset($data['progress']);
        }

        if ($canManageAssignees) {
            $newAssigneeIds = collect($request->input('assigned_to', []))
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
            $data['assigned_to'] = $newAssigneeIds[0] ?? null;
            $data['comment_reminder_enabled'] = $request->boolean('comment_reminder_enabled');
            $data['comment_reminder_mode'] = $data['comment_reminder_mode'] ?? $task->comment_reminder_mode ?? 'before_shift_end';
            $data['comment_reminder_minutes'] = $data['comment_reminder_minutes'] ?? $task->comment_reminder_minutes ?? 60;
            $data['comment_reminder_hours'] = $data['comment_reminder_hours'] ?? $task->comment_reminder_hours ?? 4;
        } else {
            unset(
                $data['assigned_to'],
                $data['comment_reminder_enabled'],
                $data['comment_reminder_mode'],
                $data['comment_reminder_minutes'],
                $data['comment_reminder_hours']
            );
            $newAssigneeIds = $previousAssigneeIds;
        }

        $task->update($data);
        $this->saveUploadedAttachments($request, $task, null);

        if ($canManageAssignees) {
            $task->assignees()->sync($newAssigneeIds);
            if ($request->has('owner_ids')) {
                $newOwnerIds = collect($request->input('owner_ids', []))
                    ->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
                if (!empty($newOwnerIds)) {
                    $task->owners()->sync($newOwnerIds);
                }
            }
            $addedAssigneeIds = array_values(array_diff($newAssigneeIds, $previousAssigneeIds));
            if (!empty($addedAssigneeIds)) {
                $this->notifyAssignment($task, $addedAssigneeIds);
            }
        }

        $changes = [];
        if ($previousStatus !== $task->status) {
            $changes[] = 'Status: ' . ucwords(str_replace('_', ' ', $previousStatus)) . ' → ' . ucwords(str_replace('_', ' ', $task->status));
        }
        if ($previousPriority !== $task->priority) {
            $changes[] = 'Priority: ' . ucfirst($previousPriority) . ' → ' . ucfirst($task->priority);
        }
        if ($previousProgress !== (int) $task->progress) {
            $changes[] = "Completion: {$previousProgress}% → {$task->progress}%";
        }
        if (!empty($changes)) {
            $this->notifyTaskUpdated($task, $changes);
        }

        return redirect()->back()->with('success', 'Task updated successfully.');
    }

    private function canManageAssignees(ProjectTask $task): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return $user->isProjectAdmin() || $task->isOwner((int) $user->id);
    }

    public function updateStatus(Request $request, int $taskId)
    {
        $task = ProjectTask::with(['project.owners', 'assignees', 'owners'])->findOrFail($taskId);
        if (!$task->isVisibleToUser(Auth::user())) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Forbidden'], 403);
            }
            return redirect()->route('projects.index')
                ->with('error', 'You do not have access to this task.');
        }
        $previousStatus = $task->status;

        $data = $request->validate([
            'status' => 'required|in:todo,in_progress,review,completed',
        ]);

        $task->status = $data['status'];
        if ($data['status'] === 'in_progress' && empty($task->start_date)) {
            $today = Carbon::today()->format('Y-m-d');
            $task->start_date = $today;
            if (empty($task->end_date)) {
                $calcEnd = ProjectTask::calculateEndDateFromDuration($today, $task->duration_days, $task->duration_hours);
                if ($calcEnd !== null) {
                    $task->end_date = $calcEnd;
                }
            }
        }
        if ($data['status'] === 'completed') {
            $task->progress = 100;
        }
        $task->save();

        if ($previousStatus !== $task->status) {
            $this->notifyTaskUpdated($task, [
                'Status: ' . ucwords(str_replace('_', ' ', $previousStatus)) . ' → ' . ucwords(str_replace('_', ' ', $task->status)),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'status' => $task->status]);
        }

        return redirect()->back()->with('success', 'Task status updated.');
    }

    public function storeComment(Request $request, int $taskId)
    {
        $task = ProjectTask::with(['project.owners', 'assignee', 'assignees', 'owners', 'creator'])->findOrFail($taskId);
        if (!$task->isVisibleToUser(Auth::user())) {
            return redirect()->route('projects.index')
                ->with('error', 'You do not have access to this task.');
        }

        $data = $request->validate([
            'comment'       => 'required|string|max:5000',
            'attachments'   => 'nullable|array',
            'attachments.*' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt,zip,log,conf,cfg,json,xml',
        ]);

        $comment = ProjectTaskComment::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'comment' => $data['comment'],
        ]);

        $this->saveUploadedAttachments($request, $task, $comment->id);
        $this->notifyComment($task, $comment);

        return redirect()->route('projects.tasks.show', $task->id)
            ->with('success', 'Comment posted and alerts sent.');
    }

    public function destroy(int $taskId)
    {
        $task = ProjectTask::with(['project', 'owners'])->findOrFail($taskId);
        if (!$task->isOwner((int) Auth::id())) {
            return redirect()->back()->with('error', 'Only the task owner can delete this task.');
        }

        $projectId = $task->project_id;
        $task->deleted_by = Auth::id();
        $task->save();
        $task->delete();

        return redirect()->route('projects.show', $projectId)
            ->with('success', 'Task moved to Trash. You can restore it from Trash.');
    }

    public function downloadAttachment(Request $request, int $attachmentId)
    {
        $att = ProjectTaskAttachment::with('task.project.owners')->findOrFail($attachmentId);
        if (!$att->task || !$att->task->isVisibleToUser(Auth::user())) {
            abort(403, 'Unauthorized.');
        }
        if (!Storage::disk('local')->exists($att->file_path)) {
            return redirect()->back()->with('error', 'Attachment file not found on disk.');
        }

        if ($request->boolean('inline') && $att->isImage()) {
            return response()->file(Storage::disk('local')->path($att->file_path));
        }

        return Storage::disk('local')->download($att->file_path, $att->original_name);
    }

    public function deleteAttachment(int $attachmentId)
    {
        $att = ProjectTaskAttachment::with('task.project.owners')->findOrFail($attachmentId);
        $user = Auth::user();
        $canDelete = $user && (
            $user->isProjectAdmin()
            || (int) $att->user_id === (int) $user->id
            || ($att->task && $att->task->isOwner((int) $user->id))
        );
        if (!$canDelete) {
            return redirect()->back()->with('error', 'You do not have permission to delete this attachment.');
        }

        if (Storage::disk('local')->exists($att->file_path)) {
            Storage::disk('local')->delete($att->file_path);
        }
        $att->delete();

        return redirect()->back()->with('success', 'Attachment removed.');
    }

    private function saveUploadedAttachments(Request $request, ProjectTask $task, ?int $commentId = null): void
    {
        if (!$request->hasFile('attachments')) {
            return;
        }
        foreach ((array) $request->file('attachments') as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $storedPath = $file->store("project-attachments/{$task->id}", 'local');
            ProjectTaskAttachment::create([
                'task_id'       => $task->id,
                'comment_id'    => $commentId,
                'user_id'       => Auth::id(),
                'original_name' => $file->getClientOriginalName(),
                'file_path'     => $storedPath,
                'mime_type'     => $file->getClientMimeType(),
                'file_size'     => (int) $file->getSize(),
            ]);
        }
    }

    public function myTasks()
    {
        $userId = Auth::id();
        $tasks = ProjectTask::with(['project', 'creator', 'assignees'])
            ->where(function ($q) use ($userId) {
                $q->where('assigned_to', $userId)
                  ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $userId));
            })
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

    public function clearNotifications()
    {
        ProjectNotification::where('user_id', Auth::id())->delete();

        return redirect()->back()->with('success', 'All task alerts cleared.');
    }

    private function notifyAssignment(ProjectTask $task, ?array $assigneeIds = null): void
    {
        $targetIds = $assigneeIds ?? $task->getAssigneeIds();
        if (empty($targetIds)) {
            return;
        }

        $assigner = Auth::user();
        $assignerName = $assigner ? trim($assigner->first_name . ' ' . $assigner->last_name) : 'System';
        $projectName = $task->project ? $task->project->name : 'Project';
        $taskUrl = route('projects.tasks.show', $task->id);
        $durationText = $task->duration_days ? "{$task->duration_days} day(s)" : 'N/A';
        $startText = $task->start_date ? $task->start_date->format('Y-m-d') : 'N/A';
        $endText = $task->end_date ? $task->end_date->format('Y-m-d') : 'N/A';

        foreach ($targetIds as $assigneeId) {
            $assignee = User::find($assigneeId);
            if (!$assignee) {
                continue;
            }

            $message = "{$assignerName} assigned you task \"{$task->title}\" in {$projectName}";
            ProjectNotification::create([
                'user_id' => $assignee->id,
                'task_id' => $task->id,
                'type'    => 'assigned',
                'message' => $message,
            ]);

            if ((int) $assignee->id === (int) Auth::id() || empty($assignee->email)) {
                continue;
            }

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
    }

    private function notifyTaskUpdated(ProjectTask $task, array $changes): void
    {
        $task->loadMissing(['project', 'assignees', 'owners']);
        $actor = Auth::user();
        $actorName = $actor ? trim($actor->first_name . ' ' . $actor->last_name) : 'User';
        $projectName = $task->project ? $task->project->name : 'Project';
        $taskUrl = route('projects.tasks.show', $task->id);
        $summaryText = implode(' | ', $changes);

        $recipientIds = collect($task->getAssigneeIds())
            ->merge($task->getOwnerIds())
            ->merge($task->project ? $task->project->getOwnerIds() : [])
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
                'type'    => 'task_updated',
                'message' => "{$actorName} updated \"{$task->title}\" ({$summaryText})",
            ]);

            if (empty($recipient->email)) {
                continue;
            }

            $listHtml = implode('', array_map(fn ($c) => '<li>' . e($c) . '</li>', $changes));
            $body = "<p>Hello " . e($recipient->first_name) . ",</p>"
                . "<p><strong>" . e($actorName) . "</strong> updated task <strong>" . e($task->task_code . ' — ' . $task->title) . "</strong> (Project: " . e($projectName) . "):</p>"
                . "<ul>{$listHtml}</ul>"
                . "<p><a href=\"" . e($taskUrl) . "\">Open Task</a></p>";

            $this->sendProjectEmail(
                $recipient,
                "[{$projectName}] Task Updated: {$task->title}",
                $body
            );
        }
    }

    private function notifyComment(ProjectTask $task, ProjectTaskComment $comment): void
    {
        $task->loadMissing(['project', 'assignees', 'owners']);
        $commenter = Auth::user();
        $commenterName = $commenter ? trim($commenter->first_name . ' ' . $commenter->last_name) : 'User';
        $projectName = $task->project ? $task->project->name : 'Project';
        $taskUrl = route('projects.tasks.show', $task->id);

        $recipientIds = collect([$task->created_by, $task->assigned_to])
            ->merge($task->getAssigneeIds())
            ->merge($task->getOwnerIds())
            ->merge($task->project ? $task->project->getOwnerIds() : [])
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
