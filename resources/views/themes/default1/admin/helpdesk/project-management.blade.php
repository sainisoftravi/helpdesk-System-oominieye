@extends('themes.default1.admin.layout.admin')

@section('Settings')
class="nav-link active"
@stop

@section('settings-menu-parent')
class="nav-item menu-open"
@stop

@section('settings-menu-open')
class="nav nav-treeview menu-open"
@stop

@section('project-management')
class="nav-link active"
@stop

@section('PageHeader')
<h3>Project Management Settings (Retention &amp; Triggers)</h3>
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

{{-- 1. Trash Retention Policy --}}
<div class="card card-light mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0"><i class="fa-solid fa-clock-rotate-left"></i> Deleted Projects &amp; Tasks Retention</h3>
        <a href="{{ route('projects.trash.index') }}" class="btn btn-outline-secondary btn-sm">View Trash / Restore</a>
    </div>
    <form method="POST" action="{{ route('projects.trash.retention') }}">
        @csrf
        <div class="card-body">
            <div class="row align-items-end g-3">
                <div class="col-md-4">
                    <label class="form-label">Trash Retention Period (Days)</label>
                    <input type="number" name="retention_days" class="form-control" min="0" max="3650" value="{{ $retentionDays }}" required>
                    <small class="text-muted">Deleted projects and tasks stay in Trash for this many days before auto-purge. Set <strong>0</strong> to keep forever.</small>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Retention</button>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- 2. Create Automated Trigger --}}
<div class="card card-light mb-3">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="fa-solid fa-bolt"></i> Create Automated Trigger</h3>
    </div>
    <form method="POST" action="{{ route('projects.triggers.store') }}">
        @csrf
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Trigger Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Daily Project Status Digest">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Trigger Type</label>
                    <select name="trigger_type" class="form-select">
                        <option value="status_digest">Project-Wise Open/Running/Closed Status Report</option>
                        <option value="overdue_alert">Overdue Task Alert</option>
                        <option value="due_soon">Task Due-Soon Reminder</option>
                        <option value="stale_task">Stale / No-Update Task Alert</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Frequency</label>
                    <select name="frequency" class="form-select">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label">Time</label>
                    <input type="time" name="run_time" class="form-control" value="09:00" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Threshold (Days)</label>
                    <input type="number" name="days_threshold" class="form-control" value="2" min="1" max="365">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Project Scope</label>
                    <select name="project_id" class="form-select">
                        <option value="">All Projects</option>
                        @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Department Scope</label>
                    <select name="department_id" class="form-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Recipients</label>
                    <select name="recipient_mode" class="form-select">
                        <option value="owners_and_assignees">Project Owners &amp; Assignees</option>
                        <option value="project_owners">Project Owners Only</option>
                        <option value="admins">All Admins</option>
                        <option value="custom">Custom Emails Only</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Custom / Extra Emails</label>
                    <input type="text" name="recipient_emails" class="form-control" placeholder="a@company.com, b@company.com">
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-plus"></i> Save Trigger</button>
        </div>
    </form>
</div>

{{-- 3. Configured Triggers --}}
<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title mb-0">Configured Triggers ({{ $triggers->count() }})</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Schedule</th>
                    <th>Scope</th>
                    <th>Recipients</th>
                    <th>Status</th>
                    <th>Last Run</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($triggers as $trigger)
                <tr>
                    <td class="fw-bold">{{ $trigger->name }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $trigger->trigger_type)) }}</td>
                    <td>{{ ucfirst($trigger->frequency) }} at {{ $trigger->run_time }}</td>
                    <td>
                        {{ $trigger->project ? $trigger->project->name : 'All Projects' }}
                        @if($trigger->department)
                        <div class="small text-muted">{{ $trigger->department->name }}</div>
                        @endif
                    </td>
                    <td>
                        {{ ucwords(str_replace('_', ' ', $trigger->recipient_mode)) }}
                        @if($trigger->recipient_emails)
                        <div class="small text-muted">{{ $trigger->recipient_emails }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $trigger->is_active ? 'bg-success' : 'bg-secondary' }}">
                            {{ $trigger->is_active ? 'Active' : 'Paused' }}
                        </span>
                    </td>
                    <td>
                        @if($trigger->last_run_at)
                        <div>{{ $trigger->last_run_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') }}</div>
                        <small class="text-muted">{{ $trigger->last_status }}</small>
                        @else
                        <span class="text-muted">Never</span>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <form method="POST" action="{{ route('projects.triggers.run', $trigger->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Run Now</button>
                        </form>
                        <form method="POST" action="{{ route('projects.triggers.toggle', $trigger->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                {{ $trigger->is_active ? 'Pause' : 'Enable' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('projects.triggers.destroy', $trigger->id) }}" class="d-inline" onsubmit="return confirm('Delete this trigger?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No automated triggers configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
