@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>Task: {{ $task->title }}</h3>
@stop

@section('content')
@if(Session::has('success'))
<div class="alert alert-success alert-dismissible">
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{ Session::get('success') }}
</div>
@endif
@if($errors->any())
<div class="alert alert-danger alert-dismissible">
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    <ul class="mb-0">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="mb-3">
    <a href="{{ route('projects.show', $task->project_id) }}" class="btn btn-outline-secondary btn-sm">
        &larr; Back to {{ $task->project->name }}
    </a>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="card card-light mb-3">
            <div class="card-header">
                <h3 class="card-title">Task Details</h3>
            </div>
            <form method="POST" action="{{ route('projects.tasks.update', $task->id) }}">
                @csrf
                @method('PATCH')
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Task Code</label>
                            <input type="text" class="form-control bg-light" value="{{ $task->task_code ?: ('T-' . $task->id) }}" readonly>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $task->title) }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Assigned To</label>
                            <select name="assigned_to" class="form-control">
                                <option value="">-- Unassigned --</option>
                                @foreach($agents as $agent)
                                <option value="{{ $agent->id }}" {{ (string) old('assigned_to', $task->assigned_to) === (string) $agent->id ? 'selected' : '' }}>
                                    {{ trim($agent->first_name . ' ' . $agent->last_name) }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control">
                                <option value="todo" {{ $task->status === 'todo' ? 'selected' : '' }}>To Do</option>
                                <option value="in_progress" {{ $task->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                <option value="review" {{ $task->status === 'review' ? 'selected' : '' }}>In Review</option>
                                <option value="completed" {{ $task->status === 'completed' ? 'selected' : '' }}>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-control">
                                <option value="low" {{ $task->priority === 'low' ? 'selected' : '' }}>Low</option>
                                <option value="medium" {{ $task->priority === 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="high" {{ $task->priority === 'high' ? 'selected' : '' }}>High</option>
                                <option value="urgent" {{ $task->priority === 'urgent' ? 'selected' : '' }}>Urgent</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" id="edit_task_start" class="form-control" value="{{ old('start_date', $task->start_date ? $task->start_date->format('Y-m-d') : '') }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" id="edit_task_end" class="form-control" value="{{ old('end_date', $task->end_date ? $task->end_date->format('Y-m-d') : '') }}">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">Days</label>
                            <input type="number" name="duration_days" id="edit_task_days" min="1" class="form-control" value="{{ old('duration_days', $task->duration_days) }}">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">Hours</label>
                            <input type="number" step="0.5" min="0" name="duration_hours" class="form-control" value="{{ old('duration_hours', $task->duration_hours) }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="4" class="form-control project-rich-editor">{{ old('description', $task->description) }}</textarea>
                    </div>
                    <p class="text-muted small mb-0">
                        <strong>Task Owner / Created By:</strong>
                        {{ $task->creator ? trim($task->creator->first_name . ' ' . $task->creator->last_name) : '-' }}
                        &nbsp;|&nbsp;
                        <strong>Created:</strong> {{ $task->created_at->format('d M Y H:i') }}
                    </p>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">Save Task</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card card-light">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-regular fa-comments"></i> Task Comments ({{ $task->comments->count() }})</h3>
            </div>
            <div class="card-body">
                @forelse($task->comments as $comment)
                <div class="border rounded p-2 mb-2 bg-light">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <strong>{{ $comment->user ? trim($comment->user->first_name . ' ' . $comment->user->last_name) : 'User' }}</strong>
                        <span>{{ $comment->created_at->format('d M Y H:i') }}</span>
                    </div>
                    <div>{!! nl2br(e($comment->comment)) !!}</div>
                </div>
                @empty
                <p class="text-muted">No comments yet. Post an update below — the task owner and assignee will receive an alert.</p>
                @endforelse

                <form method="POST" action="{{ route('projects.tasks.comments.store', $task->id) }}" class="mt-3">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Add Comment</label>
                        <textarea name="comment" rows="3" class="form-control" required placeholder="Write an update or question..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fa-solid fa-paper-plane"></i> Post Comment
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var startEl = document.getElementById('edit_task_start');
    var endEl = document.getElementById('edit_task_end');
    var daysEl = document.getElementById('edit_task_days');

    function calcDays() {
        if (startEl.value && endEl.value) {
            var s = new Date(startEl.value);
            var e = new Date(endEl.value);
            var diff = Math.round((e - s) / 86400000) + 1;
            if (diff >= 1) {
                daysEl.value = diff;
            }
        }
    }

    startEl.addEventListener('change', calcDays);
    endEl.addEventListener('change', calcDays);
})();
</script>
@include('themes.default1.agent.helpdesk.projects._rich_editor')
@stop
