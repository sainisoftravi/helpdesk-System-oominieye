@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>Project Management Dashboard &amp; Reports</h3>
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

{{-- Top Action Bar --}}
<div class="card card-light mb-3 d-print-none">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-folder-open"></i> All Projects
            </a>
            <a href="{{ route('projects.my-tasks') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-list-check"></i> My Tasks
            </a>
            <a href="{{ route('projects.triggers.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-bolt"></i> Automated Triggers
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('projects.dashboard.export', request()->query()) }}" class="btn btn-success btn-sm">
                <i class="fa-solid fa-file-csv"></i> Download CSV Report
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="printDashboardReport()">
                <i class="fa-solid fa-print"></i> Print / PDF
            </button>
            <form method="POST" action="{{ route('projects.dashboard.send-report', request()->query()) }}" class="d-flex flex-wrap align-items-center gap-1">
                @csrf
                <select name="recipient_mode" class="form-select form-select-sm" style="width: auto;">
                    <option value="me">Send to Me</option>
                    <option value="project_owners">Project Owners</option>
                    <option value="owners_and_assignees">Owners &amp; Assignees</option>
                    <option value="admins">All Admins</option>
                </select>
                <input type="text" name="custom_emails" class="form-control form-control-sm" style="min-width: 150px; max-width: 220px;" placeholder="Extra emails (comma sep.)">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-paper-plane"></i> Send Report Now
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Filter Bar --}}
<div class="card card-light mb-3 d-print-none">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="fa-solid fa-filter"></i> Filter Data</h3>
    </div>
    <form method="GET" action="{{ route('projects.dashboard') }}">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label small mb-1">Department</label>
                    <select name="department_id" id="filter_department_id" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ (string) ($filters['department_id'] ?? '') === (string) $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Project</label>
                    <select name="project_id" id="filter_project_id" class="form-select form-select-sm">
                        <option value="">All Projects</option>
                        @foreach($allProjects as $p)
                        <option value="{{ $p->id }}" data-department-id="{{ $p->department_id }}" {{ (string) ($filters['project_id'] ?? '') === (string) $p->id ? 'selected' : '' }}>
                            {{ $p->code }} - {{ $p->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Project Status</label>
                    <select name="project_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="active" {{ ($filters['project_status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="on_hold" {{ ($filters['project_status'] ?? '') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                        <option value="completed" {{ ($filters['project_status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="archived" {{ ($filters['project_status'] ?? '') === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Task Status</label>
                    <select name="task_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="todo" {{ ($filters['task_status'] ?? '') === 'todo' ? 'selected' : '' }}>Open (To Do)</option>
                        <option value="in_progress" {{ ($filters['task_status'] ?? '') === 'in_progress' ? 'selected' : '' }}>Running (In Progress)</option>
                        <option value="review" {{ ($filters['task_status'] ?? '') === 'review' ? 'selected' : '' }}>Running (In Review)</option>
                        <option value="completed" {{ ($filters['task_status'] ?? '') === 'completed' ? 'selected' : '' }}>Closed (Completed)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Assigned User</label>
                    <select name="assigned_to" id="filter_assigned_to" class="form-select form-select-sm">
                        <option value="">All Users</option>
                        @foreach($agents as $agent)
                        <option value="{{ $agent->id }}" data-department-id="{{ $agent->primary_dpt }}" {{ (string) ($filters['assigned_to'] ?? '') === (string) $agent->id ? 'selected' : '' }}>
                            {{ trim($agent->first_name . ' ' . $agent->last_name) }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Priority</label>
                    <select name="priority" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="low" {{ ($filters['priority'] ?? '') === 'low' ? 'selected' : '' }}>Low</option>
                        <option value="medium" {{ ($filters['priority'] ?? '') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="high" {{ ($filters['priority'] ?? '') === 'high' ? 'selected' : '' }}>High</option>
                        <option value="urgent" {{ ($filters['priority'] ?? '') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small mb-1">From Date</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label small mb-1">To Date</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-md-3 col-lg-2 d-flex align-items-end">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="overdue_only" value="1" id="overdue_only" {{ !empty($filters['overdue_only']) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="overdue_only">Overdue Only</label>
                    </div>
                </div>
                <div class="col-6 col-md-3 col-lg-6 d-flex flex-wrap align-items-end justify-content-end gap-2">
                    <a href="{{ route('projects.dashboard') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-magnifying-glass"></i> Apply Filters</button>
                </div>
            </div>
        </div>
    </form>
</div>

<div id="printable-report-area">
{{-- KPI Cards: Projects --}}
<div class="row g-3 mb-3 kpi-row">
    <div class="col-md-3 col-sm-6">
        <div class="card border-start border-primary border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Total Projects</div>
                <div class="fs-3 fw-bold">{{ $projectStats['total'] }}</div>
                <div class="small text-muted">
                    Active: <strong>{{ $projectStats['active'] }}</strong> |
                    On Hold: <strong>{{ $projectStats['on_hold'] }}</strong> |
                    Done: <strong>{{ $projectStats['completed'] }}</strong>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6">
        <div class="card border-start border-secondary border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Open Tasks (To Do)</div>
                <div class="fs-3 fw-bold">{{ $taskStats['open'] }}</div>
                <div class="small text-muted">of {{ $taskStats['total'] }} total</div>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6">
        <div class="card border-start border-info border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Running Tasks</div>
                <div class="fs-3 fw-bold text-info">{{ $taskStats['running'] }}</div>
                <div class="small text-muted">In Progress: {{ $taskStats['in_progress'] }} | Review: {{ $taskStats['review'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-6">
        <div class="card border-start border-success border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Closed Tasks</div>
                <div class="fs-3 fw-bold text-success">{{ $taskStats['closed'] }}</div>
                @php $overallPct = $taskStats['total'] > 0 ? round(($taskStats['closed'] / $taskStats['total']) * 100) : 0; @endphp
                <div class="small text-muted">{{ $overallPct }}% completed</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-start border-danger border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Overdue Tasks</div>
                <div class="fs-3 fw-bold text-danger">{{ $taskStats['overdue'] }}</div>
                <div class="small text-muted">Past end date &amp; not closed</div>
            </div>
        </div>
    </div>
</div>

{{-- Overall Task Status Bar --}}
@if($taskStats['total'] > 0)
@php
    $openPct = round(($taskStats['open'] / $taskStats['total']) * 100, 1);
    $runPct = round(($taskStats['running'] / $taskStats['total']) * 100, 1);
    $closedPct = round(($taskStats['closed'] / $taskStats['total']) * 100, 1);
@endphp
<div class="card card-light mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between small mb-1">
            <span><strong>Task Distribution</strong> ({{ $taskStats['total'] }} tasks)</span>
            <span>
                <span class="badge bg-secondary">Open {{ $openPct }}%</span>
                <span class="badge bg-info text-dark">Running {{ $runPct }}%</span>
                <span class="badge bg-success">Closed {{ $closedPct }}%</span>
            </span>
        </div>
        <div class="progress" style="height: 20px;">
            <div class="progress-bar bg-secondary" style="width: {{ $openPct }}%">{{ $taskStats['open'] }} Open</div>
            <div class="progress-bar bg-info text-dark" style="width: {{ $runPct }}%">{{ $taskStats['running'] }} Running</div>
            <div class="progress-bar bg-success" style="width: {{ $closedPct }}%">{{ $taskStats['closed'] }} Closed</div>
        </div>
    </div>
</div>
@endif

<div class="row g-3 mb-3">
    {{-- Project-Wise Task Status --}}
    <div class="col-lg-7">
        <div class="card card-light h-100">
            <div class="card-header">
                <h3 class="card-title mb-0">Project-Wise Task Status</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Project</th>
                            <th>Health</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Open</th>
                            <th class="text-center">Running</th>
                            <th class="text-center">Closed</th>
                            <th class="text-center">Overdue</th>
                            <th>Done / Pending</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projectBreakdown as $row)
                        @php
                            $p = $row['project'];
                            $healthBadge = match($row['health']) {
                                'Delayed' => 'bg-danger',
                                'At Risk' => 'bg-warning text-dark',
                                default   => 'bg-success',
                            };
                        @endphp
                        <tr>
                            <td><span class="badge bg-light text-dark border">{{ $p->code }}</span></td>
                            <td>
                                <a href="{{ route('projects.show', $p->id) }}" class="fw-bold text-decoration-none">{{ $p->name }}</a>
                                <div class="small text-muted">{{ $p->department ? $p->department->name : '-' }}</div>
                            </td>
                            <td><span class="badge {{ $healthBadge }}">{{ $row['health'] }}</span></td>
                            <td class="text-center">{{ $row['total'] }}</td>
                            <td class="text-center">{{ $row['open'] }}</td>
                            <td class="text-center text-info fw-bold">{{ $row['running'] }}</td>
                            <td class="text-center text-success fw-bold">{{ $row['closed'] }}</td>
                            <td class="text-center text-danger fw-bold">{{ $row['overdue'] }}</td>
                            <td style="min-width: 115px;">
                                <div class="progress" style="height: 14px;">
                                    <div class="progress-bar bg-success" style="width: {{ $row['pct'] }}%;">{{ $row['pct'] }}%</div>
                                </div>
                                <small class="text-muted">{{ $row['pending_pct'] ?? max(0, 100 - $row['pct']) }}% Pending</small>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-3">No matching projects.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- User Workload Breakdown --}}
    <div class="col-lg-5">
        <div class="card card-light h-100">
            <div class="card-header">
                <h3 class="card-title mb-0">Tasks Assigned to Users</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Open</th>
                            <th class="text-center">Running</th>
                            <th class="text-center">Closed</th>
                            <th class="text-center">Overdue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($userWorkload as $uRow)
                        <tr>
                            <td>{{ trim($uRow['user']->first_name . ' ' . $uRow['user']->last_name) ?: $uRow['user']->user_name }}</td>
                            <td class="text-center fw-bold">{{ $uRow['total'] }}</td>
                            <td class="text-center">{{ $uRow['open'] }}</td>
                            <td class="text-center text-info fw-bold">{{ $uRow['running'] }}</td>
                            <td class="text-center text-success fw-bold">{{ $uRow['closed'] }}</td>
                            <td class="text-center text-danger fw-bold">{{ $uRow['overdue'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No assigned tasks in current filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Filtered Task List --}}
<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title mb-0">Filtered Tasks ({{ $tasks->count() }})</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Task Code</th>
                    <th>Project</th>
                    <th>Title</th>
                    <th>Assigned To</th>
                    <th>Priority</th>
                    <th>Status &amp; %</th>
                    <th>Created</th>
                    <th>Due Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                <tr>
                    <td><span class="badge bg-light text-dark border">{{ $task->task_code ?: ('T-' . $task->id) }}</span></td>
                    <td>{{ $task->project ? $task->project->name : '-' }}</td>
                    <td>
                        <a href="{{ route('projects.tasks.show', $task->id) }}" class="fw-bold text-decoration-none">{{ $task->title }}</a>
                        @if($task->isOverdue())
                        <span class="badge bg-danger ms-1">Overdue</span>
                        @endif
                    </td>
                    <td>
                        @php $taskAssignees = $task->allAssignees(); @endphp
                        @if($taskAssignees->isNotEmpty())
                            @foreach($taskAssignees as $person)
                                <span class="badge bg-light text-dark border">{{ trim($person->first_name . ' ' . $person->last_name) }}</span>
                            @endforeach
                        @else
                            <span class="text-muted">Unassigned</span>
                        @endif
                    </td>
                    <td>{{ ucfirst($task->priority) }}</td>
                    <td>
                        {{ ucwords(str_replace('_', ' ', $task->status)) }}
                        <div>
                            <span class="badge bg-success">{{ (int) $task->progress }}% Done</span>
                            <span class="badge bg-warning text-dark">{{ $task->pendingPercentage() }}% Pending</span>
                        </div>
                    </td>
                    <td class="text-nowrap"><small>{{ $task->created_at ? $task->created_at->copy()->timezone('Asia/Kolkata')->format('d M Y H:i') : '-' }}</small></td>
                    <td>{{ $task->end_date ? $task->end_date->format('d M Y') : '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-3">No tasks match the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>

<script>
function printDashboardReport() {
    var area = document.getElementById('printable-report-area');
    if (!area) return;

    var iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    var logoUrl = @json(asset('lb-faveo/media/images/logo.png?v=2'));
    var doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><head><title>Project & Task Status Report</title><style>' +
        '@page { size: landscape; margin: 10mm; }' +
        'body { font-family: Arial, sans-serif; color: #222; font-size: 12px; margin: 0; padding: 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }' +
        '.report-header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #0d6efd; padding-bottom: 8px; margin-bottom: 12px; }' +
        '.report-header img { max-height: 42px; width: auto; }' +
        'h2 { margin: 0 0 2px 0; color: #0d6efd; font-size: 18px; text-align: right; }' +
        '.meta { color: #666; font-size: 11px; text-align: right; }' +
        '.row { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }' +
        '.kpi-row > div { flex: 1 1 18%; min-width: 130px; }' +
        '.col-lg-7, .col-lg-5 { flex: 0 0 100% !important; width: 100% !important; max-width: 100% !important; }' +
        '.card { border: 1px solid #dee2e6; border-radius: 4px; margin-bottom: 12px; background: #fff; break-inside: avoid; width: 100%; }' +
        '.card-header { background: #f8f9fa; padding: 6px 10px; border-bottom: 1px solid #dee2e6; font-weight: bold; }' +
        '.card-title { margin: 0; font-size: 14px; }' +
        '.card-body { padding: 8px 10px; }' +
        '.card-body.p-0 { padding: 0; }' +
        '.fs-3 { font-size: 20px; font-weight: bold; }' +
        '.small { font-size: 11px; }' +
        '.text-muted { color: #6c757d; }' +
        '.text-success { color: #198754; }' +
        '.text-danger { color: #dc3545; }' +
        '.text-info { color: #0dcaf0; }' +
        'table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: auto; }' +
        'th, td { border: 1px solid #dee2e6; padding: 5px 6px; text-align: left; vertical-align: middle; }' +
        'th { background: #f8f9fa; font-weight: bold; }' +
        '.text-center { text-align: center; }' +
        '.badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 10px; border: 1px solid #ccc; background: #f8f9fa; color: #222; }' +
        '.bg-success { background: #198754 !important; color: #fff !important; border-color: #198754; }' +
        '.bg-danger { background: #dc3545 !important; color: #fff !important; border-color: #dc3545; }' +
        '.bg-warning { background: #ffc107 !important; color: #000 !important; border-color: #ffc107; }' +
        '.bg-info { background: #0dcaf0 !important; color: #000 !important; border-color: #0dcaf0; }' +
        '.bg-secondary { background: #6c757d !important; color: #fff !important; border-color: #6c757d; }' +
        '.progress { height: 14px; background: #e9ecef; border-radius: 3px; overflow: hidden; display: flex; }' +
        '.progress-bar { font-size: 10px; line-height: 14px; text-align: center; color: #fff; }' +
        'a { color: #0d6efd; text-decoration: none; }' +
        '</style></head><body>' +
        '<div class="report-header">' +
            '<div><img id="print-logo" src="' + logoUrl + '" alt="Company Logo"></div>' +
            '<div><h2>OomniEye Helpdesk — Project &amp; Task Status Report</h2><div class="meta">Printed on ' + new Date().toLocaleString() + '</div></div>' +
        '</div>' +
        area.innerHTML +
        '</body></html>');
    doc.close();

    var triggered = false;
    function doPrint() {
        if (triggered) return;
        triggered = true;
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        setTimeout(function () {
            if (iframe.parentNode) document.body.removeChild(iframe);
        }, 1000);
    }

    var img = doc.getElementById('print-logo');
    if (img && !img.complete) {
        img.onload = doPrint;
        img.onerror = doPrint;
        setTimeout(doPrint, 1200);
    } else {
        setTimeout(doPrint, 250);
    }
}

(function () {
    var deptEl = document.getElementById('filter_department_id');
    var projEl = document.getElementById('filter_project_id');
    var userEl = document.getElementById('filter_assigned_to');

    function filterByDepartment(selectEl, deptId) {
        if (!selectEl) return;
        var selectedOpt = selectEl.options[selectEl.selectedIndex];
        for (var i = 0; i < selectEl.options.length; i++) {
            var opt = selectEl.options[i];
            if (!opt.value) {
                opt.hidden = false;
                continue;
            }
            var optDept = opt.getAttribute('data-department-id') || '';
            var match = !deptId || optDept === deptId;
            opt.hidden = !match;
            opt.disabled = !match;
        }
        if (selectedOpt && selectedOpt.value && selectedOpt.hidden) {
            selectEl.value = '';
        }
    }

    function applyDeptFilter() {
        var deptId = deptEl ? deptEl.value : '';
        filterByDepartment(projEl, deptId);
        filterByDepartment(userEl, deptId);
    }

    if (deptEl) {
        deptEl.addEventListener('change', applyDeptFilter);
        applyDeptFilter();
    }
})();
</script>
@stop
