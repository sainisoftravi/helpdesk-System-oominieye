@extends('themes.default1.admin.layout.admin')

@section('Staffs')
class="nav-link active"
@stop

@section('staff-menu-parent')
class="nav-item menu-open"
@stop

@section('staff-menu-open')
class="nav nav-treeview menu-open"
@stop

@section('agents')
class="nav-link active"
@stop

@section('HeadInclude')
@stop
<!-- header -->
@section('PageHeader')
<h3>{{Lang::get('lang.staffs')}}</h3>
@stop
<!-- /header -->
<!-- breadcrumbs -->
@section('breadcrumbs')
<ol class="breadcrumb">

</ol>
@stop
<!-- /breadcrumbs -->
<!-- content -->
@section('content')

<!-- open a form -->
<?php //dd($user->agent_tzone); ?>
{!! html()->modelForm($user, 'PATCH', url('agents/'.$user->id))->open() !!}

@if(Session::has('errors'))
<?php //dd($errors); ?>
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>Alert!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    <br/>
    @if($errors->first('user_name'))
    <li class="error-message-padding">{!! $errors->first('user_name', ':message') !!}</li>
    @endif
    @if($errors->first('first_name'))
    <li class="error-message-padding">{!! $errors->first('first_name', ':message') !!}</li>
    @endif
    @if($errors->first('last_name'))
    <li class="error-message-padding">{!! $errors->first('last_name', ':message') !!}</li>
    @endif
    @if($errors->first('email'))
    <li class="error-message-padding">{!! $errors->first('email', ':message') !!}</li>
    @endif
    @if($errors->first('ext'))
    <li class="error-message-padding">{!! $errors->first('ext', ':message') !!}</li>
    @endif
    @if($errors->first('phone_number'))
    <li class="error-message-padding">{!! $errors->first('phone_number', ':message') !!}</li>
    @endif
    @if($errors->first('mobile'))
    <li class="error-message-padding">{!! $errors->first('mobile', ':message') !!}</li>
    @endif
    @if($errors->first('active'))
    <li class="error-message-padding">{!! $errors->first('active', ':message') !!}</li>
    @endif
    @if($errors->first('role'))
    <li class="error-message-padding">{!! $errors->first('role', ':message') !!}</li>
    @endif
    @if($errors->first('group'))
    <li class="error-message-padding">{!! $errors->first('group', ':message') !!}</li>
    @endif
    @if($errors->first('primary_department'))
    <li class="error-message-padding">{!! $errors->first('primary_department', ':message') !!}</li>
    @endif
    @if($errors->first('agent_time_zone'))
    <li class="error-message-padding">{!! $errors->first('agent_time_zone', ':message') !!}</li>
    @endif
    @if($errors->first('team'))
    <li class="error-message-padding">{!! $errors->first('team', ':message') !!}</li>
    @endif 
</div>
@endif
@if(Session::has('fails2'))
    <div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>Alert!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    <br/>
        <li class="error-message-padding">{!! Session::get('fails2') !!}</li>
    </div>
@endif
<!-- <section class="app-content"> -->
<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title">{!! Lang::get('lang.edit_an_agent') !!}</h3>	
    </div>
    <div class="card-body">

        <div class="row">
            <!-- username -->
            <div class="col-sm-4 mb-3 {{ $errors->has('user_name') ? 'has-error' : '' }}">

                {!! html()->label(Lang::get('lang.user_name'), 'user_name') !!} <span class="text-red"> *</span>

                {!! html()->text('user_name', null)->class('form-control') !!}

            </div>

            <!-- firstname -->
            <div class="col-sm-4 mb-3 {{ $errors->has('first_name') ? 'has-error' : '' }}">

                {!! html()->label(Lang::get('lang.first_name'), 'first_name') !!} <span class="text-red"> *</span>

                {!! html()->text('first_name', null)->class('form-control') !!}

            </div>

            <!-- Lastname -->
            <div class="col-sm-4 mb-3 {{ $errors->has('last_name') ? 'has-error' : '' }}">

                {!! html()->label(Lang::get('lang.last_name'), 'last_name') !!} <span class="text-red"> *</span>

                {!! html()->text('last_name', null)->class('form-control') !!}

            </div>

        </div>

        <div class="row">
            <!-- Email -->
            <div class="col-sm-4 mb-3 {{ $errors->has('email') ? 'has-error' : '' }}">

                {!! html()->label(Lang::get('lang.email_address'), 'email') !!} <span class="text-red"> *</span>

                {!! html()->email('email', null)->class('form-control') !!}

            </div>

            <div class="col-sm-1 mb-3 {{ $errors->has('ext') ? 'has-error' : '' }}">

                <label for="ext">EXT</label>	

                {!! html()->text('ext', null)->class('form-control') !!}

            </div>
            <!--country code-->
            <div class="col-sm-1 mb-3 {{ Session::has('country_code') ? 'has-error' : '' }}">

                {!! html()->label(Lang::get('lang.country-code'), 'country_code') !!}
                {!! html()->text('country_code', null)->class('form-control')->placeholder($phonecode)->attributes(['title' => Lang::get('lang.enter-country-phone-code')]) !!}

            </div>
            <!-- phone -->
            <div class="col-sm-3 mb-3 {{ $errors->has('phone_number') ? 'has-error' : '' }}">

                {!! html()->label(Lang::get('lang.phone'), 'phone_number') !!}

                {!! html()->text('phone_number', null)->class('form-control') !!}

            </div>

            <!-- Mobile -->
            <div class="col-sm-3 mb-3 {{ $errors->has('mobile') ? 'has-error' : '' }}">

                {!! html()->label(Lang::get('lang.mobile_number'), 'mobile') !!}

                {!! html()->input('tel', 'mobile', null)->class('form-control')->attributes(['inputmode' => 'numeric', 'pattern' => '[0-9]*']) !!}

            </div>

        </div>

        <div class="row">
            <!-- assigned group -->
            <div class="col-sm-4 mb-3 {{ $errors->has('group') ? 'has-error' : '' }}">
                {!! html()->label(Lang::get('lang.assigned_group'), 'assign_group') !!} <span class="text-red"> *</span>

                {!! html()->select('group', [''=>Lang::get('lang.select_a_group'), Lang::get('lang.groups')=>$groups->pluck('name','id')->toArray()], $user->assign_group)->class('form-control select') !!}
            </div>

            <!-- primary department -->
            <div class="col-sm-4 mb-3 {{ $errors->has('primary_department') ? 'has-error' : '' }}">
                {!! html()->label(Lang::get('lang.primary_department'), 'primary_dpt') !!} <span class="text-red"> *</span>

                {!! html()->select('primary_department', [''=>Lang::get('lang.select_a_department'), Lang::get('lang.departments')=>$departments->pluck('name','id')->toArray()], $user->primary_dpt)->class('form-control select') !!}
            </div>

            <!-- agent timezone -->
            <div class="col-sm-4 mb-3 {{ $errors->has('agent_time_zone') ? 'has-error' : '' }}">
                {!! html()->label(Lang::get('lang.agent_time_zone'), 'agent_tzone') !!} <span class="text-red"> *</span>

                {!! html()->select('agent_time_zone', [''=>Lang::get('lang.select_a_time_zone'), Lang::get('lang.time_zones')=>$timezones->pluck('name','id')->toArray()], $user->agent_tzone)->class('form-control select') !!}
            </div>
        </div>

        <div class="row">
            <div class="col-sm-4 mb-3">
                <label for="country">Country</label>
                <?php $countries = App\Model\helpdesk\Utility\CountryCode::orderBy('name')->pluck('name', 'name')->toArray(); ?>
                {!! html()->select('country', ['' => '-- Select Country --'] + $countries, old('country', $user->country ?? null))->class('form-control') !!}
            </div>
        </div>

        @if(isset($workShifts))
        <div class="row">
            <div class="col-sm-4 mb-3">
                <label for="work_shift_id">Work Shift (Business Hours &amp; Working Days)</label>
                <select name="work_shift_id" id="work_shift_id" class="form-control">
                    <option value="">-- Optional --</option>
                    @foreach($workShifts as $shift)
                    <option value="{{ $shift->id }}" {{ (string) old('work_shift_id', $user->work_shift_id) === (string) $shift->id ? 'selected' : '' }}>
                        {{ $shift->country }}: {{ $shift->name }} ({{ $shift->start_time }}-{{ $shift->end_time }} {{ $shift->timezone }})
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 mb-3 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input type="checkbox" class="form-check-input" id="mute_ticket_alerts" name="mute_ticket_alerts" value="1" {{ old('mute_ticket_alerts', !empty($user->mute_ticket_alerts)) ? 'checked' : '' }}>
                    <label class="form-check-label" for="mute_ticket_alerts">
                        <strong>Mute Ticket &amp; Reply Email Alerts</strong>
                        <small class="d-block text-muted">Executive / Director Mode: receives only own created ticket alerts &amp; summary reports.</small>
                    </label>
                </div>
            </div>
        </div>
        @endif

        <div class="row">
            <div class="col-sm-3 mb-3 d-flex align-items-end">
                <div>
                    <div class="form-check mb-1">
                        <input type="checkbox" class="form-check-input" id="vacation_mode" name="vacation_mode" value="1" {{ old('vacation_mode', !empty($user->vacation_mode)) ? 'checked' : '' }}>
                        <label class="form-check-label" for="vacation_mode">
                            <strong>On Leave / Vacation Mode</strong>
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="reassign_open_tickets" name="reassign_open_tickets" value="1">
                        <label class="form-check-label small text-muted" for="reassign_open_tickets">Also move open tickets to backup/unassigned</label>
                    </div>
                </div>
            </div>
            <div class="col-sm-3 mb-3">
                <label for="vacation_start_date">Vacation Start (Date &amp; Time)</label>
                <input type="datetime-local" name="vacation_start_date" id="vacation_start_date" class="form-control" value="{{ old('vacation_start_date', $user->vacation_start_date ? \Carbon\Carbon::parse($user->vacation_start_date)->format('Y-m-d\TH:i') : '') }}">
            </div>
            <div class="col-sm-3 mb-3">
                <label for="vacation_end_date">Vacation End (Date &amp; Time)</label>
                <input type="datetime-local" name="vacation_end_date" id="vacation_end_date" class="form-control" value="{{ old('vacation_end_date', $user->vacation_end_date ? \Carbon\Carbon::parse($user->vacation_end_date)->format('Y-m-d\TH:i') : '') }}">
            </div>
            <div class="col-sm-3 mb-3">
                <label for="backup_agent_id">Backup Agent (When on Leave)</label>
                <select name="backup_agent_id" id="backup_agent_id" class="form-control">
                    <option value="">-- Team / Unassigned Fallback --</option>
                    @foreach(($backupAgents ?? []) as $ba)
                    <option value="{{ $ba->id }}" {{ (string) old('backup_agent_id', $user->backup_agent_id) === (string) $ba->id ? 'selected' : '' }}>{{ trim($ba->first_name . ' ' . $ba->last_name) ?: $ba->user_name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-4">
                <!-- acccount type -->
                <div class="mb-3 {{ $errors->has('active') ? 'has-error' : '' }}">

                    {!! html()->label(Lang::get('lang.status'), 'active') !!}

                    <div class="row">
                        <div class="col-sm-3">
                            {!! html()->radio('active', (string) old('active', $user->active) === '1', '1') !!} {{ Lang::get('lang.active') }}
                        </div>
                        <div class="col-sm-3">
                            {!! html()->radio('active', (string) old('active', $user->active) === '0', '0') !!} {{Lang::get('lang.inactive')}}
                        </div>
                    </div>

                </div>
            </div>

            <div class="col-sm-4">
                  <!-- role -->
                <div class="mb-3 {{ $errors->has('role') ? 'has-error' : '' }}">

                    {!! html()->label(Lang::get('lang.role'), 'role') !!}
                    @php
                        $currentRoleVal = old('role', $user->isSuperAdmin() ? 'super_admin' : $user->role);
                        $selectedDirectorDepts = array_map('strval', (array) old('director_dept_ids', $user->directorDepartmentIds()));
                    @endphp
                    <div class="row">
                        @if(Auth::user()?->isSuperAdmin())
                        <div class="col-sm-3">
                            <input type="radio" name="role" value="super_admin" {{ $currentRoleVal === 'super_admin' ? 'checked' : '' }}> Super Admin
                        </div>
                        @endif
                        <div class="col-sm-3">
                            <input type="radio" name="role" value="admin" {{ $currentRoleVal === 'admin' ? 'checked' : '' }}> {{Lang::get('lang.admin')}}
                        </div>
                        <div class="col-sm-3">
                            <input type="radio" name="role" value="agent" {{ $currentRoleVal === 'agent' ? 'checked' : '' }}> {{Lang::get('lang.agent')}}
                        </div>
                        <div class="col-sm-3">
                            <input type="radio" name="role" value="director" {{ $currentRoleVal === 'director' ? 'checked' : '' }}> Director
                        </div>
                    </div>
                </div>
                <!-- Visible Departments for Director -->
                <div class="mb-3 {{ $currentRoleVal === 'director' ? '' : 'd-none' }}" id="director_departments_box">
                    <label class="fw-bold">Visible Departments (Director)</label>
                    <small class="d-block text-muted mb-1">Select which departments this Director can see on Dashboard, Tickets &amp; Reports. Leave all unchecked to show all departments.</small>
                    <div class="border rounded p-2" style="max-height: 140px; overflow-y: auto;">
                        @foreach($departments as $dept)
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="dir_dept_{{ $dept->id }}" name="director_dept_ids[]" value="{{ $dept->id }}" {{ in_array((string) $dept->id, $selectedDirectorDepts, true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="dir_dept_{{ $dept->id }}">{{ $dept->name }}</label>
                        </div>
                        @endforeach
                    </div>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        var box = document.getElementById('director_departments_box');
                        var muteCb = document.getElementById('mute_ticket_alerts');
                        document.querySelectorAll('input[name="role"]').forEach(function (radio) {
                            radio.addEventListener('change', function () {
                                var isDir = this.value === 'director' && this.checked;
                                if (box) box.classList.toggle('d-none', !isDir);
                                if (isDir && muteCb) muteCb.checked = true;
                            });
                        });
                    });
                </script>
                <!-- Gender -->
                <div class="mb-3 {{ $errors->has('gender') ? 'has-error' : '' }}">
                    {!! html()->label(Lang::get('lang.gender'), 'gender') !!}
                    <div class="row">
                        <div class="col-sm-3">
                            {!! html()->radio('gender', (string) old('gender', $user->gender ?? '1') === '1', '1') !!} {{Lang::get('lang.male')}}
                        </div>
                        <div class="col-sm-3">
                            {!! html()->radio('gender', (string) old('gender', $user->gender ?? '1') === '0', '0') !!} {{Lang::get('lang.female')}}
                        </div>
                    </div>
                </div>
                <!-- Project Management Role -->
                <div class="mb-3">
                    <label>Project Management Role</label>
                    <div class="row">
                        <div class="col-sm-5">
                            <input type="radio" name="project_role" value="project_admin" {{ old('project_role', $user->project_role ?? 'project_member') === 'project_admin' ? 'checked' : '' }}> Project Admin
                        </div>
                        <div class="col-sm-6">
                            <input type="radio" name="project_role" value="project_member" {{ old('project_role', $user->project_role ?? 'project_member') !== 'project_admin' ? 'checked' : '' }}> Project Member
                        </div>
                    </div>
                </div>
                @if(Auth::user()?->isSuperAdmin())
                <div class="mb-3">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="can_view_team_activity" name="can_view_team_activity" value="1" {{ old('can_view_team_activity', !empty($user->can_view_team_activity)) ? 'checked' : '' }}>
                        <label class="form-check-label" for="can_view_team_activity">
                            <strong>Allow Team Activity / Login Monitor</strong>
                            <small class="d-block text-muted">Super Admin Only: grants access to view agent Online/Offline/Last Login.</small>
                        </label>
                    </div>
                </div>
                @endif
                @if(Auth::user()?->isSuperAdmin() || $user->role === 'agent' || (int) $user->id === (int) Auth::id())
                <!-- Change Password -->
                <div class="mb-3 border rounded p-2 bg-light">
                    <label class="fw-bold mb-1">Change Password <small class="text-muted fw-normal">(leave blank to keep current)</small></label>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <input type="password" name="new_password" class="form-control form-control-sm" placeholder="New password (min 6 chars)" autocomplete="new-password">
                        </div>
                        <div class="col-sm-6">
                            <input type="password" name="new_password_confirmation" class="form-control form-control-sm" placeholder="Confirm new password" autocomplete="new-password">
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <div class="col-sm-4">
                <!-- team -->
                <div class="mb-3 {{ $errors->has('team') ? 'has-error' : '' }}">
                    {!! html()->label(Lang::get('lang.assigned_team'), 'agent_tzone') !!} <span class="text-red"> *</span>
                </div>
                @foreach($teams as $key => $val)
                <div class="mb-3 ">
                    <input type="checkbox" name="team[]" value="<?php echo $val; ?> " <?php
                    if (in_array($val, $assign)) {
                        echo ('checked');
                    }
                    ?> > &nbsp;<?php echo "  " . $key; ?><br/>
                </div>
                @endforeach
            </div>
        </div>

         <div>
            {!! html()->label(Lang::get('lang.agent_signature'), 'agent_signature') !!}
            {!! html()->textarea('agent_sign', null)->class('form-control')->attributes(['size' => '30x5']) !!}
        </div>
    </div>
    <div class="card-footer">
        {!! html()->submit(Lang::get('lang.update'))->class('btn btn-primary') !!}
    </div>
</div>
{!! html()->closeModelForm() !!}
@stop