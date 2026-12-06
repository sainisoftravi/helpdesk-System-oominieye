@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>Country-Wise Work Shifts &amp; Business Hours</h3>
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

<div class="mb-3 d-flex flex-wrap justify-content-between gap-2">
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ url('admin') }}" class="btn btn-outline-secondary btn-sm">&larr; Admin Panel</a>
        <a href="{{ route('projects.dashboard') }}" class="btn btn-outline-primary btn-sm">Project Dashboard</a>
        <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary btn-sm">All Projects</a>
    </div>
</div>

@php
    $isEdit = !empty($editingShift);
    $selectedDays = $isEdit ? $editingShift->getWorkingDaysArray() : [1, 2, 3, 4, 5];
    $selectedTz = old('timezone', $isEdit ? $editingShift->timezone : 'Asia/Kolkata');
@endphp

<div class="card card-light mb-3">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0">
            <i class="fa-solid fa-clock"></i>
            {{ $isEdit ? 'Edit Work Shift: ' . $editingShift->name : 'Create Country-Wise Shift & Working Days' }}
        </h3>
        @if($isEdit)
        <a href="{{ route('projects.shifts.index') }}" class="btn btn-outline-secondary btn-sm">Cancel Edit</a>
        @endif
    </div>
    <form method="POST" action="{{ $isEdit ? route('projects.shifts.update', $editingShift->id) : route('projects.shifts.store') }}">
        @csrf
        @if($isEdit)
            @method('PATCH')
        @endif
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Shift Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $isEdit ? $editingShift->name : '') }}" placeholder="e.g. India IST Day Shift">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Country <span class="text-danger">*</span></label>
                    <input type="text" name="country" class="form-control" required value="{{ old('country', $isEdit ? $editingShift->country : '') }}" placeholder="e.g. India">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Timezone <span class="text-danger">*</span></label>
                    <select name="timezone" class="form-select" required>
                        @foreach($timezones as $tz)
                        <option value="{{ $tz }}" {{ $selectedTz === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Shift Start <span class="text-danger">*</span></label>
                    <input type="time" name="start_time" class="form-control" value="{{ old('start_time', $isEdit ? $editingShift->start_time : '09:30') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Shift End <span class="text-danger">*</span></label>
                    <input type="time" name="end_time" class="form-control" value="{{ old('end_time', $isEdit ? $editingShift->end_time : '18:30') }}" required>
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label d-block">Working Weekdays <span class="text-danger">*</span></label>
                @php
                    $days = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
                @endphp
                @foreach($days as $num => $label)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="working_days[]" value="{{ $num }}" id="day_{{ $num }}" {{ in_array($num, $selectedDays, true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="day_{{ $num }}">{{ $label }}</label>
                </div>
                @endforeach
            </div>
        </div>
        <div class="card-footer text-end">
            @if($isEdit)
            <a href="{{ route('projects.shifts.index') }}" class="btn btn-secondary me-1">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Update Work Shift</button>
            @else
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-plus"></i> Save Work Shift</button>
            @endif
        </div>
    </form>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-light h-100">
            <div class="card-header">
                <h3 class="card-title mb-0">Configured Shifts ({{ $shifts->count() }})</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Shift</th>
                            <th>Country &amp; Timezone</th>
                            <th>Hours</th>
                            <th>Working Days</th>
                            <th>Users</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shifts as $shift)
                        <tr>
                            <td class="fw-bold">{{ $shift->name }}</td>
                            <td>
                                <div>{{ $shift->country }}</div>
                                <small class="text-muted">{{ $shift->timezone }}</small>
                            </td>
                            <td class="text-nowrap">{{ $shift->start_time }} &ndash; {{ $shift->end_time }}</td>
                            <td><small>{{ $shift->workingDaysLabel() }}</small></td>
                            <td class="text-center">{{ $shift->users_count }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('projects.shifts.index', ['edit' => $shift->id]) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                                <form method="POST" action="{{ route('projects.shifts.destroy', $shift->id) }}" class="d-inline" onsubmit="return confirm('Delete this shift?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No shifts configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-light h-100">
            <div class="card-header">
                <h3 class="card-title mb-0">Assign Shift to Team Members</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Assigned Shift &amp; Working Days</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ trim($u->first_name . ' ' . $u->last_name) ?: $u->user_name }}</div>
                                <small class="text-muted">{{ $u->email }}</small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ ucfirst($u->role) }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('projects.shifts.assign') }}" class="d-flex gap-2">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $u->id }}">
                                    <select name="work_shift_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">-- Default (Mon-Fri 09:00-18:00 UTC) --</option>
                                        @foreach($shifts as $shift)
                                        <option value="{{ $shift->id }}" {{ (int) $u->work_shift_id === (int) $shift->id ? 'selected' : '' }}>
                                            {{ $shift->country }}: {{ $shift->name }} ({{ $shift->start_time }}-{{ $shift->end_time }} {{ $shift->timezone }})
                                        </option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop
