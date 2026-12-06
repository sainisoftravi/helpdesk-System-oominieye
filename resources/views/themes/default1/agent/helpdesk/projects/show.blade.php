@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>{{ $project->code }} &mdash; {{ $project->name }}</h3>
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

@php
    $pct = $project->completionPercentage();
    $pendingPct = $project->pendingPercentage();
@endphp

<div class="card card-light mb-3">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-8">
                <p class="mb-1 text-muted">
                    <strong>Owner(s):</strong> {{ $project->allOwners()->map(fn ($o) => trim($o->first_name . ' ' . $o->last_name))->implode(', ') ?: '-' }}
                    &nbsp;|&nbsp;
                    <strong>Department:</strong> {{ $project->department ? $project->department->name : '-' }}
                    &nbsp;|&nbsp;
                    <strong>Created:</strong> {{ $project->created_at ? $project->created_at->format('d M Y H:i') : '-' }}
                    &nbsp;|&nbsp;
                    <strong>Timeline:</strong>
                    {{ $project->start_date ? $project->start_date->format('d M Y') : 'N/A' }}
                    &rarr;
                    {{ $project->end_date ? $project->end_date->format('d M Y') : 'N/A' }}
                </p>
                @if($project->description)
                <div class="mb-2">{!! $project->description !!}</div>
                @endif
                <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height: 18px; max-width: 420px;">
                        <div class="progress-bar bg-success" style="width: {{ $pct }}%;">{{ $pct }}% Complete</div>
                    </div>
                    <span class="badge bg-warning text-dark">{{ $pendingPct }}% Pending</span>
                </div>
            </div>
            <div class="col-md-4 text-md-end mt-2 mt-md-0">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('projects.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Back</a>
                @if($project->isOwner((int) Auth::id()))
                <form method="POST" action="{{ route('projects.destroy', $project->id) }}" class="d-inline" onsubmit="return confirm('Delete this project and all its tasks?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete Project</button>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>

@php
    $canCreateTask = $project->canUserCreateTask(Auth::user());
    $canAssignOthers = Auth::user()?->isProjectAdmin() || $project->isOwner((int) Auth::id());
@endphp
@if($canCreateTask)
<div id="create-task-panel" class="{{ $errors->any() ? '' : 'd-none' }}">
<div class="card card-light mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0"><i class="fa-solid fa-plus"></i> Create Task</h3>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="text-muted">Created : <strong>{{ now()->format('d M Y H:i') }}</strong></span>
            <span>Task Code : <strong>{{ $nextTaskCode }}</strong></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="close-create-task">Cancel</button>
        </div>
    </div>
    <form method="POST" action="{{ route('projects.tasks.store', $project->id) }}">
        @csrf
        <div class="card-body">
            <div class="row g-2">
                <div class="col-12 col-lg-4 mb-2">
                    <label class="form-label">Task Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="{{ old('title') }}" required placeholder="e.g. Setup firewall rules">
                </div>
                @if($canAssignOthers)
                <div class="col-12 col-md-6 col-lg-4 mb-2">
                    <label class="form-label">Assign To @if($project->department) <small class="text-muted">({{ $project->department->name }})</small> @endif</label>
                    @php $oldAssignees = collect(old('assigned_to', []))->map(fn ($v) => (int) $v)->all(); @endphp
                    <select name="assigned_to[]" class="form-control project-multi-select" multiple>
                        @foreach($agents as $agent)
                        <option value="{{ $agent->id }}" {{ in_array((int) $agent->id, $oldAssignees, true) ? 'selected' : '' }}>
                            {{ trim($agent->first_name . ' ' . $agent->last_name) }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-4 mb-2">
                    <label class="form-label">Task Owner(s)</label>
                    @php $oldOwners = collect(old('owner_ids', $project->getOwnerIds()))->map(fn ($v) => (int) $v)->all(); @endphp
                    <select name="owner_ids[]" class="form-control project-multi-select" multiple>
                        @foreach($allAgents as $staff)
                        <option value="{{ $staff->id }}" {{ in_array((int) $staff->id, $oldOwners, true) ? 'selected' : '' }}>
                            {{ trim($staff->first_name . ' ' . $staff->last_name) }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @else
                <div class="col-12 col-md-6 col-lg-4 mb-2">
                    <label class="form-label">Assign To</label>
                    <input type="text" class="form-control bg-light" value="{{ trim(Auth::user()->first_name . ' ' . Auth::user()->last_name) }}" readonly>
                </div>
                @endif
            </div>
            <div class="row g-2">
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-control">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="todo" selected>To Do</option>
                        <option value="in_progress">In Progress</option>
                        <option value="review">In Review</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" id="new_task_start" class="form-control" value="{{ old('start_date') }}">
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" id="new_task_end" class="form-control" value="{{ old('end_date') }}">
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <label class="form-label">Duration <small class="text-muted">(e.g. 2h, 1d)</small></label>
                    <input type="text" name="duration_input" id="new_task_duration" class="form-control" value="{{ old('duration_input') }}" placeholder="e.g. 2h, 1d, 2d">
                </div>
                <div class="col-6 col-md-4 col-lg-2 mb-2">
                    <label class="form-label">Completion (%)</label>
                    <input type="number" min="0" max="100" name="progress" class="form-control" value="{{ old('progress', 0) }}">
                </div>
            </div>
            @if($project->isOwner((int) Auth::id()) || Auth::user()?->isProjectAdmin())
            <div class="row border rounded p-2 mb-2 bg-light mx-0 align-items-center">
                <div class="col-md-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="comment_reminder_enabled" value="1" id="new_task_reminder">
                        <label class="form-check-label small fw-bold" for="new_task_reminder">
                            Enable Status Comment Reminder (Owner/Admin only)
                        </label>
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="comment_reminder_mode" class="form-select form-select-sm">
                        <option value="before_shift_end" selected>Before User's Shift Ends (Once/Day)</option>
                        <option value="interval_hours">Every X Hours During Shift</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2 align-items-center">
                    <input type="number" name="comment_reminder_minutes" class="form-control form-control-sm" value="60" min="5" max="480" title="Minutes before shift end">
                    <small class="text-muted text-nowrap">mins before shift end</small>
                </div>
            </div>
            @endif
            <div class="mb-2">
                <label class="form-label">Task Description</label>
                <textarea name="description" rows="2" class="form-control project-rich-editor" placeholder="Describe what needs to be done...">{{ old('description') }}</textarea>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-plus"></i> Create Task</button>
        </div>
    </form>
</div>
</div>
@endif

<div class="card card-light">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h3 class="card-title mb-0">Project Tasks ({{ $tasks->count() }})</h3>
            @if($canCreateTask)
            <button type="button" class="btn btn-success btn-sm" id="open-create-task">
                <i class="fa-solid fa-plus"></i> Create Task
            </button>
            @endif
        </div>
        <form method="GET" action="{{ route('projects.show', $project->id) }}" class="d-flex flex-wrap gap-2">
            <select name="task_status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="todo" {{ request('task_status') === 'todo' ? 'selected' : '' }}>To Do</option>
                <option value="in_progress" {{ request('task_status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="review" {{ request('task_status') === 'review' ? 'selected' : '' }}>In Review</option>
                <option value="completed" {{ request('task_status') === 'completed' ? 'selected' : '' }}>Completed</option>
            </select>
            <select name="assigned_to" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Assignees</option>
                @foreach($agents as $agent)
                <option value="{{ $agent->id }}" {{ (string) request('assigned_to') === (string) $agent->id ? 'selected' : '' }}>
                    {{ trim($agent->first_name . ' ' . $agent->last_name) }}
                </option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Task</th>
                    <th>Created</th>
                    <th>Assigned To</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Duration</th>
                    <th>Priority</th>
                    <th>Status &amp; %</th>
                    <th>Comments</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                @php
                    $priorityBadge = match($task->priority) {
                        'urgent' => 'bg-danger',
                        'high'   => 'bg-warning text-dark',
                        'medium' => 'bg-info text-dark',
                        default  => 'bg-secondary',
                    };
                @endphp
                <tr>
                    <td><span class="badge bg-light text-dark border">{{ $task->task_code ?: ('T-' . $task->id) }}</span></td>
                    <td>
                        <a href="{{ route('projects.tasks.show', $task->id) }}" class="fw-bold text-decoration-none">
                            {{ $task->title }}
                        </a>
                        @if($task->isOverdue())
                        <span class="badge bg-danger ms-1">Overdue</span>
                        @endif
                    </td>
                    <td class="text-nowrap"><small>{{ $task->created_at ? $task->created_at->format('d M Y H:i') : '-' }}</small></td>
                    <td>
                        @php $taskAssignees = $task->allAssignees(); @endphp
                        @if($taskAssignees->isNotEmpty())
                            @foreach($taskAssignees as $person)
                                <span class="badge bg-light text-dark border mb-1">{{ trim($person->first_name . ' ' . $person->last_name) }}</span>
                            @endforeach
                        @else
                            <span class="text-muted">Unassigned</span>
                        @endif
                    </td>
                    <td>{{ $task->start_date ? $task->start_date->format('d M Y') : '-' }}</td>
                    <td>{{ $task->end_date ? $task->end_date->format('d M Y') : '-' }}</td>
                    <td>{{ $task->formatDuration() ?: '-' }}</td>
                    <td><span class="badge {{ $priorityBadge }}">{{ ucfirst($task->priority) }}</span></td>
                    <td>
                        <form method="POST" action="{{ route('projects.tasks.status', $task->id) }}">
                            @csrf
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="todo" {{ $task->status === 'todo' ? 'selected' : '' }}>To Do</option>
                                <option value="in_progress" {{ $task->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                <option value="review" {{ $task->status === 'review' ? 'selected' : '' }}>In Review</option>
                                <option value="completed" {{ $task->status === 'completed' ? 'selected' : '' }}>Completed</option>
                            </select>
                        </form>
                        <div class="mt-1">
                            <span class="badge bg-success">{{ (int) $task->progress }}% Done</span>
                            <span class="badge bg-warning text-dark">{{ $task->pendingPercentage() }}% Pending</span>
                        </div>
                    </td>
                    <td>
                        <a href="{{ route('projects.tasks.show', $task->id) }}" class="btn btn-outline-primary btn-sm">
                            <i class="fa-regular fa-comments"></i> {{ $task->comments->count() }}
                        </a>
                    </td>
                    <td>
                        <a href="{{ route('projects.tasks.show', $task->id) }}" class="btn btn-primary btn-sm">View</a>
                        @if($task->isOwner((int) Auth::id()))
                        <form method="POST" action="{{ route('projects.tasks.destroy', $task->id) }}" class="d-inline" onsubmit="return confirm('Delete this task?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="text-center text-muted py-4">No tasks found in this project.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var startEl = document.getElementById('new_task_start');
    var endEl = document.getElementById('new_task_end');
    var durEl = document.getElementById('new_task_duration');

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
        var hMatch = s.match(/(\d+(?:\.\d+)?)\s*h\b/);
        if (dMatch) return Math.max(1, Math.round(parseFloat(dMatch[1])));
        if (hMatch) {
            var hrs = parseFloat(hMatch[1]);
            return hrs <= 8 ? 0 : Math.ceil(hrs / 8);
        }
        if (!isNaN(parseFloat(s)) && isFinite(s)) return Math.max(1, Math.round(parseFloat(s)));
        return null;
    }

    function calcFromDates() {
        if (startEl.value && endEl.value) {
            var s = new Date(startEl.value + 'T00:00:00');
            var e = new Date(endEl.value + 'T00:00:00');
            var diff = Math.round((e - s) / 86400000);
            if (diff >= 0) {
                durEl.value = Math.max(1, diff) + 'd';
            }
        }
    }

    function calcEndFromStartAndDuration() {
        if (!startEl.value) return;
        var addDays = parseAddDays(durEl.value);
        if (addDays !== null) {
            var parts = startEl.value.split('-');
            var dt = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
            dt.setDate(dt.getDate() + addDays);
            endEl.value = formatLocalYmd(dt);
        }
    }

    startEl.addEventListener('change', function () {
        if (durEl.value && !endEl.value) {
            calcEndFromStartAndDuration();
        } else {
            calcFromDates();
        }
    });
    endEl.addEventListener('change', calcFromDates);
    durEl.addEventListener('change', calcEndFromStartAndDuration);
})();

window.addEventListener('load', function () {
    function initProjectSelect2() {
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('.project-multi-select').select2({
                width: '100%',
                placeholder: 'Search & select user(s)...',
                allowClear: true,
                closeOnSelect: false
            });
        }
    }
    initProjectSelect2();

    var panel = document.getElementById('create-task-panel');
    var openBtn = document.getElementById('open-create-task');
    var closeBtn = document.getElementById('close-create-task');

    if (openBtn && panel) {
        openBtn.addEventListener('click', function () {
            panel.classList.remove('d-none');
            initProjectSelect2();
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
    if (closeBtn && panel) {
        closeBtn.addEventListener('click', function () {
            panel.classList.add('d-none');
        });
    }
});
</script>
@include('themes.default1.agent.helpdesk.projects._rich_editor')
@stop
