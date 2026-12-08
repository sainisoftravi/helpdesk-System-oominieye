@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>Projects</h3>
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

<div class="card card-light">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h3 class="card-title mb-0">All Projects</h3>
            <div class="btn-group btn-group-sm ms-md-3">
                <a href="{{ route('projects.index') }}" class="btn {{ !$statusFilter ? 'btn-primary' : 'btn-outline-secondary' }}">All</a>
                <a href="{{ route('projects.index', ['status' => 'active']) }}" class="btn {{ $statusFilter === 'active' ? 'btn-primary' : 'btn-outline-secondary' }}">Active</a>
                <a href="{{ route('projects.index', ['status' => 'on_hold']) }}" class="btn {{ $statusFilter === 'on_hold' ? 'btn-primary' : 'btn-outline-secondary' }}">On Hold</a>
                <a href="{{ route('projects.index', ['status' => 'completed']) }}" class="btn {{ $statusFilter === 'completed' ? 'btn-primary' : 'btn-outline-secondary' }}">Completed</a>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            @if(Auth::user()?->isProjectAdmin())
            <a href="{{ route('projects.dashboard') }}" class="btn btn-info text-white btn-sm me-1">
                <i class="fa-solid fa-chart-pie"></i> Dashboard &amp; Reports
            </a>
            <a href="{{ route('projects.triggers.index') }}" class="btn btn-outline-dark btn-sm me-1">
                <i class="fa-solid fa-bolt"></i> Triggers
            </a>
            @endif
            <a href="{{ route('projects.my-tasks') }}" class="btn btn-outline-primary btn-sm me-1">
                <i class="fa-solid fa-list-check"></i> My Tasks
            </a>
            <a href="{{ route('projects.trash.index') }}" class="btn btn-outline-danger btn-sm me-1">
                <i class="fa-solid fa-trash-can-arrow-up"></i> Trash / Restore
            </a>
            @if(Auth::user()?->isProjectAdmin())
            <a href="{{ route('projects.create') }}" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus"></i> New Project
            </a>
            @endif
        </div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Project Name</th>
                    <th>Owner</th>
                    <th>Department</th>
                    <th>Created</th>
                    <th>Timeline</th>
                    <th>Tasks</th>
                    <th>Progress</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projects as $project)
                @php
                    $totalTasks = $project->tasks->count();
                    $doneTasks = $project->tasks->where('status', 'completed')->count();
                    $pct = $project->completionPercentage();
                    $pendingPct = $project->pendingPercentage();
                    $badge = match($project->status) {
                        'active'    => 'bg-success',
                        'on_hold'   => 'bg-warning text-dark',
                        'completed' => 'bg-info',
                        default     => 'bg-secondary',
                    };
                @endphp
                <tr>
                    <td><span class="badge bg-light text-dark border">{{ $project->code }}</span></td>
                    <td>
                        <a href="{{ route('projects.show', $project->id) }}" class="fw-bold text-decoration-none">
                            {{ $project->name }}
                        </a>
                    </td>
                    <td>
                        @php $projectOwners = $project->allOwners(); @endphp
                        @if($projectOwners->isNotEmpty())
                            @foreach($projectOwners as $po)
                                <span class="badge bg-light text-dark border">{{ trim($po->first_name . ' ' . $po->last_name) }}</span>
                            @endforeach
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $project->department ? $project->department->name : '-' }}</td>
                    <td class="text-nowrap"><small>{{ $project->created_at ? $project->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') : '-' }}</small></td>
                    <td>
                        {{ $project->start_date ? $project->start_date->format('d M Y') : '-' }}
                        &rarr;
                        {{ $project->end_date ? $project->end_date->format('d M Y') : '-' }}
                    </td>
                    <td>{{ $doneTasks }} / {{ $totalTasks }}</td>
                    <td style="min-width: 130px;">
                        <div class="progress" style="height: 16px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pct }}%;">{{ $pct }}%</div>
                        </div>
                    </td>
                    <td>
                        <span class="badge {{ $badge }}">{{ ucwords(str_replace('_', ' ', $project->status)) }}</span>
                        @if($totalTasks > 0)
                        <span class="badge bg-warning text-dark">{{ $pendingPct }}% Pending</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('projects.show', $project->id) }}" class="btn btn-primary btn-sm">Open</a>
                        <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                        @if($project->isOwner((int) Auth::id()))
                        <form method="POST" action="{{ route('projects.destroy', $project->id) }}" class="d-inline" onsubmit="return confirm('Delete this project and all its tasks?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center text-muted py-4">
                        No projects yet. Click <strong>New Project</strong> to create your first project.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
