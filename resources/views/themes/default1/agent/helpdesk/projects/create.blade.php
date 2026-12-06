@extends('themes.default1.agent.layout.agent')

@section('Projects')
class="nav-link active"
@stop

@section('PageHeader')
<h3>Create Project</h3>
@stop

@section('content')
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

<div class="card card-light">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="card-title mb-0">New Project Details</h3>
        <div class="d-flex flex-wrap gap-3">
            <span class="text-muted">Created : <strong>{{ now('Asia/Kolkata')->format('d M Y H:i') }}</strong></span>
            <span>Project Code : <strong>{{ $nextCode }}</strong></span>
        </div>
    </div>
    <form method="POST" action="{{ route('projects.store') }}">
        @csrf
        <div class="card-body">
            <div class="row">
                <div class="col-md-8 mb-3">
                    <label class="form-label">Project Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="on_hold" {{ old('status') === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                        <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="archived" {{ old('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label">Project Owner(s)</label>
                    @php $oldOwnerIds = collect(old('owner_ids', [Auth::id()]))->map(fn ($v) => (int) $v)->all(); @endphp
                    <select name="owner_ids[]" class="form-control project-multi-select" multiple>
                        @foreach($agents as $agent)
                        <option value="{{ $agent->id }}" {{ in_array((int) $agent->id, $oldOwnerIds, true) ? 'selected' : '' }}>
                            {{ trim($agent->first_name . ' ' . $agent->last_name) }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-control">
                        <option value="">-- Optional --</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ (string) old('department_id') === (string) $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Users Allowed to Create Tasks <small class="text-muted">(Project Admins &amp; Owners can always create)</small></label>
                @php $oldCreators = collect(old('task_creator_ids', []))->map(fn ($v) => (int) $v)->all(); @endphp
                <select name="task_creator_ids[]" class="form-control project-multi-select" multiple>
                    @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" {{ in_array((int) $agent->id, $oldCreators, true) ? 'selected' : '' }}>
                        {{ trim($agent->first_name . ' ' . $agent->last_name) }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control project-rich-editor" placeholder="Describe project goals and scope...">{{ old('description') }}</textarea>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a href="{{ route('projects.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-success">Create Project</button>
        </div>
    </form>
</div>
@include('themes.default1.agent.helpdesk.projects._rich_editor')
<script>
window.addEventListener('load', function () {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('.project-multi-select').select2({
            width: '100%',
            placeholder: 'Search & select owner(s)...',
            allowClear: true,
            closeOnSelect: false
        });
    }
});
</script>
@stop
