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
@if(Session::has('error'))
<div class="alert alert-danger alert-dismissible">
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{ Session::get('error') }}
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

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card card-light mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h3 class="card-title mb-0">Task Details</h3>
                <div class="d-flex flex-wrap gap-3 align-items-center">
                    <span class="text-muted">Created : <strong>{{ $task->created_at ? $task->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') : '-' }}</strong></span>
                    <span>Task Code : <strong>{{ $task->task_code ?: ('T-' . $task->id) }}</strong></span>
                </div>
            </div>
            <form method="POST" action="{{ route('projects.tasks.update', $task->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div class="card-body">
                    @php
                        $isOwnerOrAdmin = !empty($canManageAssignees);
                        $canEditStartDate = $isOwnerOrAdmin || $task->start_date === null;
                    @endphp
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            @if($isOwnerOrAdmin)
                            <input type="text" name="title" class="form-control" value="{{ old('title', $task->title) }}" required>
                            @else
                            <input type="text" class="form-control bg-light" value="{{ $task->title }}" readonly>
                            @endif
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Assigned To</label>
                            @php
                                $selectedIds = old('assigned_to', $task->getAssigneeIds());
                                $selectedIds = collect($selectedIds)->map(fn ($v) => (int) $v)->all();
                                $currentAssignees = $task->allAssignees();
                            @endphp
                            @if($canManageAssignees)
                            <select name="assigned_to[]" class="form-control project-multi-select" multiple>
                                @foreach($agents as $agent)
                                <option value="{{ $agent->id }}" {{ in_array((int) $agent->id, $selectedIds, true) ? 'selected' : '' }}>
                                    {{ trim($agent->first_name . ' ' . $agent->last_name) }}
                                </option>
                                @endforeach
                            </select>
                            @else
                            <div class="border rounded p-2 bg-light">
                                @forelse($currentAssignees as $person)
                                <span class="badge bg-secondary me-1 mb-1">{{ trim($person->first_name . ' ' . $person->last_name) }}</span>
                                @empty
                                <span class="text-muted small">Unassigned</span>
                                @endforelse
                            </div>
                            @endif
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
                            @if($isOwnerOrAdmin)
                            <select name="priority" class="form-control">
                                <option value="low" {{ $task->priority === 'low' ? 'selected' : '' }}>Low</option>
                                <option value="medium" {{ $task->priority === 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="high" {{ $task->priority === 'high' ? 'selected' : '' }}>High</option>
                                <option value="urgent" {{ $task->priority === 'urgent' ? 'selected' : '' }}>Urgent</option>
                            </select>
                            @else
                            <input type="text" class="form-control bg-light" value="{{ ucfirst($task->priority) }}" readonly>
                            @endif
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6 col-md-4 mb-2">
                            <label class="form-label d-flex justify-content-between align-items-center">
                                <span>Start Date</span>
                                @if($canEditStartDate)
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btn_start_today">Start Today</button>
                                @endif
                            </label>
                            <input type="date" @if($canEditStartDate) name="start_date" @endif id="edit_task_start" class="form-control {{ !$canEditStartDate ? 'bg-light' : '' }}" value="{{ old('start_date', $task->start_date ? $task->start_date->format('Y-m-d') : '') }}" {{ !$canEditStartDate ? 'readonly' : '' }}>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" id="edit_task_end" class="form-control {{ empty($canManageAssignees) ? 'bg-light' : '' }}" value="{{ old('end_date', $task->end_date ? $task->end_date->format('Y-m-d') : '') }}" {{ empty($canManageAssignees) ? 'readonly' : '' }}>
                        </div>
                        <div class="col-6 col-md-3 mb-2">
                            <label class="form-label">Duration</label>
                            <input type="text" name="duration_input" id="edit_task_duration" class="form-control {{ empty($canManageAssignees) ? 'bg-light' : '' }}" value="{{ old('duration_input', $task->formatDuration()) }}" placeholder="e.g. 2h, 1d, 2d" {{ empty($canManageAssignees) ? 'readonly' : '' }}>
                        </div>
                        <div class="col-6 col-md-2 mb-2">
                            <label class="form-label">Completion (%)</label>
                            <input type="number" name="progress" min="0" max="100" class="form-control" value="{{ old('progress', (int) $task->progress) }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><strong>Task Progress</strong></span>
                            <span>
                                <span class="badge bg-success">{{ (int) $task->progress }}% Done</span>
                                <span class="badge bg-warning text-dark">{{ $task->pendingPercentage() }}% Pending</span>
                            </span>
                        </div>
                        <div class="progress" style="height: 16px;">
                            <div class="progress-bar bg-success" style="width: {{ (int) $task->progress }}%;">{{ (int) $task->progress }}%</div>
                        </div>
                    </div>
                    @if(!empty($canManageReminder))
                    <div class="border rounded p-2 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="small"><i class="fa-solid fa-bell"></i> Status Comment Reminder Settings (Owner / Admin Only)</strong>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="comment_reminder_enabled" value="1" id="edit_task_reminder" {{ $task->comment_reminder_enabled ? 'checked' : '' }}>
                                <label class="form-check-label small" for="edit_task_reminder">Enabled</label>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Reminder Timing Mode</label>
                                <select name="comment_reminder_mode" class="form-select form-select-sm">
                                    <option value="before_shift_end" {{ ($task->comment_reminder_mode ?? 'before_shift_end') === 'before_shift_end' ? 'selected' : '' }}>Before User's Shift Ends (Once/Working Day)</option>
                                    <option value="interval_hours" {{ $task->comment_reminder_mode === 'interval_hours' ? 'selected' : '' }}>Every X Hours During Shift</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Mins Before Shift End</label>
                                <input type="number" name="comment_reminder_minutes" min="5" max="480" class="form-control form-control-sm" value="{{ old('comment_reminder_minutes', $task->comment_reminder_minutes ?? 60) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Interval (Hours)</label>
                                <input type="number" name="comment_reminder_hours" min="1" max="72" class="form-control form-control-sm" value="{{ old('comment_reminder_hours', $task->comment_reminder_hours ?? 4) }}">
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Task Owner(s)</label>
                            @php
                                $selectedOwnerIds = collect(old('owner_ids', $task->getOwnerIds()))->map(fn ($v) => (int) $v)->all();
                                $currentOwners = $task->allOwners();
                            @endphp
                            @if($canManageAssignees)
                            <select name="owner_ids[]" class="form-control project-multi-select" multiple>
                                @foreach($allAgents as $staff)
                                <option value="{{ $staff->id }}" {{ in_array((int) $staff->id, $selectedOwnerIds, true) ? 'selected' : '' }}>
                                    {{ trim($staff->first_name . ' ' . $staff->last_name) }}
                                </option>
                                @endforeach
                            </select>
                            @else
                            <div class="border rounded p-2 bg-light">
                                @forelse($currentOwners as $ownerUser)
                                <span class="badge bg-primary me-1 mb-1">{{ trim($ownerUser->first_name . ' ' . $ownerUser->last_name) }}</span>
                                @empty
                                <span class="text-muted small">-</span>
                                @endforelse
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        @if($isOwnerOrAdmin)
                        <textarea name="description" rows="4" class="form-control project-rich-editor">{{ old('description', $task->description) }}</textarea>
                        @else
                        <div class="border rounded p-3 bg-light">{!! $task->description ?: '<span class="text-muted">No description.</span>' !!}</div>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Attach Files <small class="text-muted">(Max 10MB each: images, PDF, Office, zip, logs)</small></label>
                        <input type="file" name="attachments[]" class="form-control form-control-sm" multiple>
                    </div>
                    @php $taskFiles = $task->attachments->whereNull('comment_id'); @endphp
                    @if($taskFiles->isNotEmpty())
                    <div class="mb-3">
                        <label class="form-label">Task Attachments ({{ $taskFiles->count() }})</label>
                        <div class="list-group">
                            @foreach($taskFiles as $att)
                            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                                <div class="d-flex align-items-center gap-2">
                                    @if($att->isImage())
                                    <a href="{{ route('projects.attachments.download', [$att->id, 'inline' => 1]) }}" target="_blank">
                                        <img src="{{ route('projects.attachments.download', [$att->id, 'inline' => 1]) }}" alt="{{ $att->original_name }}" style="height: 36px; width: 36px; object-fit: cover; border-radius: 4px; border: 1px solid #dee2e6;">
                                    </a>
                                    @else
                                    <i class="fa-solid fa-paperclip text-secondary"></i>
                                    @endif
                                    <div>
                                        <a href="{{ route('projects.attachments.download', $att->id) }}" class="fw-bold text-decoration-none small">{{ $att->original_name }}</a>
                                        <div class="text-muted" style="font-size: 11px;">
                                            {{ $att->formattedSize() }} &bull; {{ $att->user ? trim($att->user->first_name . ' ' . $att->user->last_name) : 'User' }} &bull; {{ $att->created_at->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('projects.attachments.download', $att->id) }}" class="btn btn-outline-primary btn-sm">Download</a>
                                    @if(Auth::user()?->isProjectAdmin() || (int) $att->user_id === (int) Auth::id() || $task->isOwner((int) Auth::id()))
                                    <button type="submit" form="del-att-{{ $att->id }}" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this attachment?');">Delete</button>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    <p class="text-muted small mb-0">
                        <strong>Created By:</strong>
                        {{ $task->creator ? trim($task->creator->first_name . ' ' . $task->creator->last_name) : '-' }}
                        &nbsp;|&nbsp;
                        <strong>Created:</strong> {{ $task->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') }}
                    </p>
                </div>
                <div class="card-footer d-flex flex-wrap justify-content-between gap-2">
                    <button type="submit" class="btn btn-primary">Save Task</button>
                    @if($task->isOwner((int) Auth::id()))
                    <button type="submit" form="delete-task-form" class="btn btn-outline-danger">Delete Task</button>
                    @endif
                </div>
            </form>
            @if($task->isOwner((int) Auth::id()))
            <form id="delete-task-form" method="POST" action="{{ route('projects.tasks.destroy', $task->id) }}" onsubmit="return confirm('Delete this task?');">
                @csrf
                @method('DELETE')
            </form>
            @endif
            @foreach($task->attachments->whereNull('comment_id') as $att)
                @if(Auth::user()?->isProjectAdmin() || (int) $att->user_id === (int) Auth::id() || $task->isOwner((int) Auth::id()))
                <form id="del-att-{{ $att->id }}" method="POST" action="{{ route('projects.attachments.destroy', $att->id) }}">
                    @csrf
                    @method('DELETE')
                </form>
                @endif
            @endforeach
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card card-light">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-regular fa-comments"></i> Task Comments ({{ $task->comments->count() }})</h3>
            </div>
            <div class="card-body">
                @forelse($task->comments as $comment)
                <div class="border rounded p-2 mb-2 bg-light">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <strong>{{ $comment->user ? trim($comment->user->first_name . ' ' . $comment->user->last_name) : 'User' }}</strong>
                        <span>{{ $comment->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') }}</span>
                    </div>
                    <div>{!! nl2br(e($comment->comment)) !!}</div>
                    @if($comment->attachments->isNotEmpty())
                    <div class="mt-2 d-flex flex-wrap gap-2">
                        @foreach($comment->attachments as $cAtt)
                        <a href="{{ route('projects.attachments.download', $cAtt->id) }}" class="badge bg-white text-primary border text-decoration-none p-1">
                            <i class="fa-solid fa-paperclip"></i> {{ $cAtt->original_name }} ({{ $cAtt->formattedSize() }})
                        </a>
                        @endforeach
                    </div>
                    @endif
                </div>
                @empty
                <p class="text-muted">No comments yet.</p>
                @endforelse

                <form method="POST" action="{{ route('projects.tasks.comments.store', $task->id) }}" enctype="multipart/form-data" class="mt-3">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Add Comment</label>
                        <textarea name="comment" rows="3" class="form-control" required placeholder="Write an update or question..."></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Attach Files <small class="text-muted">(optional)</small></label>
                        <input type="file" name="attachments[]" class="form-control form-control-sm" multiple>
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
    var durEl = document.getElementById('edit_task_duration');
    var startTodayBtn = document.getElementById('btn_start_today');

    function formatLocalYmd(dt) {
        var y = dt.getFullYear();
        var m = String(dt.getMonth() + 1).padStart(2, '0');
        var d = String(dt.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function parseAddDays(str) {
        if (!str) return null;
        var s = str.toLowerCase().trim();
        var dMatch = s.match(/(\d+(?:\.\d+)?)\s*d\b/);
        var hMatch = dMatch ? null : s.match(/(\d+(?:\.\d+)?)\s*h\b/);
        if (dMatch) return Math.max(1, Math.round(parseFloat(dMatch[1])));
        if (hMatch) {
            var hrs = parseFloat(hMatch[1]);
            return hrs <= 8 ? 0 : Math.ceil(hrs / 8);
        }
        if (!isNaN(parseFloat(s)) && isFinite(s)) return Math.max(1, Math.round(parseFloat(s)));
        return null;
    }

    function calcEndFromDuration() {
        if (!startEl.value) return;
        var addDays = parseAddDays(durEl.value);
        if (addDays !== null) {
            var parts = startEl.value.split('-');
            var dt = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
            dt.setDate(dt.getDate() + addDays);
            endEl.value = formatLocalYmd(dt);
        }
    }

    function calcDurationFromDates() {
        if (startEl.value && endEl.value && !durEl.readOnly) {
            var s = new Date(startEl.value + 'T00:00:00');
            var e = new Date(endEl.value + 'T00:00:00');
            var diff = Math.round((e - s) / 86400000);
            if (diff >= 0) {
                durEl.value = Math.max(1, diff) + 'd';
            }
        }
    }

    startEl.addEventListener('change', function () {
        if (durEl.value) {
            calcEndFromDuration();
        } else {
            calcDurationFromDates();
        }
    });
    endEl.addEventListener('change', calcDurationFromDates);
    durEl.addEventListener('change', calcEndFromDuration);

    if (startTodayBtn) {
        startTodayBtn.addEventListener('click', function () {
            startEl.value = formatLocalYmd(new Date());
            calcEndFromDuration();
        });
    }
})();

window.addEventListener('load', function () {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('.project-multi-select').select2({
            width: '100%',
            placeholder: 'Search & select user(s)...',
            allowClear: true,
            closeOnSelect: false
        });
    }
});
</script>
@include('themes.default1.agent.helpdesk.projects._rich_editor')
@stop
