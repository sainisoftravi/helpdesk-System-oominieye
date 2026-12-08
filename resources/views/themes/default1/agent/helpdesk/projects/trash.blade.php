@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>Deleted Projects &amp; Tasks (Trash &amp; Retention)</h3>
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

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Back to Projects</a>

    @if($isProjectAdmin)
    <form method="POST" action="{{ route('projects.trash.retention') }}" class="d-flex flex-wrap align-items-center gap-2 bg-light border rounded px-3 py-2">
        @csrf
        <label class="form-label mb-0 small fw-bold"><i class="fa-solid fa-clock-rotate-left"></i> Trash Retention (Days):</label>
        <input type="number" name="retention_days" class="form-control form-control-sm" style="width: 90px;" min="0" max="3650" value="{{ $retentionDays }}" title="0 = Keep Forever">
        <small class="text-muted">(0 = Keep Forever)</small>
        <button type="submit" class="btn btn-primary btn-sm">Save Retention</button>
    </form>
    @else
    <span class="badge bg-light text-dark border p-2">
        Retention Policy: {{ $retentionDays === 0 ? 'Keep Forever' : $retentionDays . ' day(s)' }}
    </span>
    @endif
</div>

{{-- Deleted Projects --}}
<div class="card card-light mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0"><i class="fa-solid fa-folder-minus"></i> Deleted Projects ({{ $deletedProjects->count() }})</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Project Name</th>
                    <th>Owner(s)</th>
                    <th>Deleted By</th>
                    <th>Deleted At</th>
                    <th>Auto-Purge</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deletedProjects as $project)
                <tr>
                    <td><span class="badge bg-light text-dark border">{{ $project->code }}</span></td>
                    <td class="fw-bold">{{ $project->name }}</td>
                    <td>{{ $project->allOwners()->map(fn ($o) => trim($o->first_name . ' ' . $o->last_name))->implode(', ') ?: '-' }}</td>
                    <td>{{ $project->deletedByUser ? trim($project->deletedByUser->first_name . ' ' . $project->deletedByUser->last_name) : '-' }}</td>
                    <td class="text-nowrap"><small>{{ $project->deleted_at ? $project->deleted_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') : '-' }}</small></td>
                    <td class="text-nowrap">
                        @if($retentionDays === 0)
                            <span class="badge bg-secondary">Never</span>
                        @elseif($project->deleted_at)
                            <small>{{ $project->deleted_at->copy()->addDays($retentionDays)->timezone('Asia/Kolkata')->format('d M Y') }}</small>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <form method="POST" action="{{ route('projects.trash.projects.restore', $project->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-rotate-left"></i> Restore</button>
                        </form>
                        <form method="POST" action="{{ route('projects.trash.projects.force', $project->id) }}" class="d-inline" onsubmit="return confirm('Permanently delete this project and all its tasks? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete Permanently</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-3">No deleted projects in Trash.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Deleted Tasks --}}
<div class="card card-light">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0"><i class="fa-solid fa-trash-can"></i> Deleted Tasks ({{ $deletedTasks->count() }})</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Task Code</th>
                    <th>Project</th>
                    <th>Title</th>
                    <th>Owner(s)</th>
                    <th>Deleted By</th>
                    <th>Deleted At</th>
                    <th>Auto-Purge</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deletedTasks as $task)
                <tr>
                    <td><span class="badge bg-light text-dark border">{{ $task->task_code ?: ('T-' . $task->id) }}</span></td>
                    <td>{{ $task->project ? $task->project->name : '-' }}</td>
                    <td class="fw-bold">{{ $task->title }}</td>
                    <td>{{ $task->allOwners()->map(fn ($o) => trim($o->first_name . ' ' . $o->last_name))->implode(', ') ?: '-' }}</td>
                    <td>{{ $task->deletedByUser ? trim($task->deletedByUser->first_name . ' ' . $task->deletedByUser->last_name) : '-' }}</td>
                    <td class="text-nowrap"><small>{{ $task->deleted_at ? $task->deleted_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') : '-' }}</small></td>
                    <td class="text-nowrap">
                        @if($retentionDays === 0)
                            <span class="badge bg-secondary">Never</span>
                        @elseif($task->deleted_at)
                            <small>{{ $task->deleted_at->copy()->addDays($retentionDays)->timezone('Asia/Kolkata')->format('d M Y') }}</small>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <form method="POST" action="{{ route('projects.trash.tasks.restore', $task->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-rotate-left"></i> Restore</button>
                        </form>
                        <form method="POST" action="{{ route('projects.trash.tasks.force', $task->id) }}" class="d-inline" onsubmit="return confirm('Permanently delete this task? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete Permanently</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-3">No deleted tasks in Trash.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
