@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>My Tasks &amp; Alerts</h3>
@stop

@section('content')
@if(Session::has('success'))
<div class="alert alert-success alert-dismissible">
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{ Session::get('success') }}
</div>
@endif

<div class="card card-light mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0"><i class="fa-solid fa-bell"></i> Recent Task Alerts ({{ $notifications->count() }})</h3>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('projects.notifications.read') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">Mark All Read</button>
            </form>
            @if($notifications->isNotEmpty())
            <form method="POST" action="{{ route('projects.notifications.clear') }}" onsubmit="return confirm('Clear all task alerts?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="fa-solid fa-trash-can"></i> Clear
                </button>
            </form>
            @endif
        </div>
    </div>
    <div class="card-body" style="max-height: 220px; overflow-y: auto;">
        @forelse($notifications as $note)
        <div class="d-flex justify-content-between align-items-center border-bottom py-2 {{ !$note->is_read ? 'fw-bold' : 'text-muted' }}">
            <div>
                <span class="badge {{ $note->type === 'assigned' ? 'bg-primary' : 'bg-info text-dark' }} me-1">{{ ucfirst($note->type) }}</span>
                @if($note->task)
                <a href="{{ route('projects.tasks.show', $note->task_id) }}" class="text-decoration-none">{{ $note->message }}</a>
                @else
                {{ $note->message }}
                @endif
            </div>
            <small>{{ $note->created_at->diffForHumans() }}</small>
        </div>
        @empty
        <p class="text-muted mb-0">No task alerts yet.</p>
        @endforelse
    </div>
</div>

<div class="card card-light">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0">Tasks Assigned to Me ({{ $tasks->count() }})</h3>
        <a href="{{ route('projects.index') }}" class="btn btn-primary btn-sm">All Projects</a>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Project</th>
                    <th>Task</th>
                    <th>Owner</th>
                    <th>Created</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Duration</th>
                    <th>Priority</th>
                    <th>Status &amp; %</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                <tr>
                    <td><span class="badge bg-light text-dark border">{{ $task->task_code ?: ('T-' . $task->id) }}</span></td>
                    <td>
                        <a href="{{ route('projects.show', $task->project_id) }}">{{ $task->project ? $task->project->name : '-' }}</a>
                    </td>
                    <td>
                        <a href="{{ route('projects.tasks.show', $task->id) }}" class="fw-bold">{{ $task->title }}</a>
                        @if($task->isOverdue())
                        <span class="badge bg-danger ms-1">Overdue</span>
                        @endif
                    </td>
                    <td>{{ $task->creator ? trim($task->creator->first_name . ' ' . $task->creator->last_name) : '-' }}</td>
                    <td class="text-nowrap"><small>{{ $task->created_at ? $task->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') : '-' }}</small></td>
                    <td>{{ $task->start_date ? $task->start_date->format('d M Y') : '-' }}</td>
                    <td>{{ $task->end_date ? $task->end_date->format('d M Y') : '-' }}</td>
                    <td>{{ $task->duration_days ? $task->duration_days . 'd' : '-' }}</td>
                    <td>{{ ucfirst($task->priority) }}</td>
                    <td>
                        {{ ucwords(str_replace('_', ' ', $task->status)) }}
                        <div>
                            <span class="badge bg-success">{{ $task->progress }}% Done</span>
                            <span class="badge bg-warning text-dark">{{ $task->pendingPercentage() }}% Pending</span>
                        </div>
                    </td>
                    <td><a href="{{ route('projects.tasks.show', $task->id) }}" class="btn btn-primary btn-sm">Open</a></td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center text-muted py-4">No tasks assigned to you yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
