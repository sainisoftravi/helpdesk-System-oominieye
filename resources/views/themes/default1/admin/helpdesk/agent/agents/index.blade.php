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
<h3>{{ Lang::get('lang.agents')}} </h3>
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
     <!-- check whether success or not -->
@if(Session::has('success'))
<div class="alert alert-success alert-dismissible">
    <i class="fa-solid  fa-circle-check"></i>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('success')}}
</div>
@endif
<!-- failure message -->
@if(Session::has('fails'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.fails') !!}!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('fails')}}
</div>
@endif
<!-- Warning Message -->
@if(Session::has('warning'))
<div class="alert alert-warning alert-dismissible">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <b>{!! Lang::get('lang.warning') !!}!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('warning')}}
</div>
@endif

<div class="card card-light">
    
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title">{!! Lang::get('lang.list_of_agents') !!} </h3>

        <?php
        $selectedDeptId = $selectedDeptId ?? (int) request('dept_id', 0);
        $departments = $departments ?? App\Model\helpdesk\Agent\Department::orderBy('name')->get();
        ?>
        <div class="card-tools d-flex align-items-center gap-2 ms-auto">
            <form method="GET" action="{{ route('agents.index') }}" class="d-inline-flex align-items-center mb-0">
                <select name="dept_id" class="form-select form-select-sm" style="min-width: 210px;" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ (int) $selectedDeptId === (int) $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </form>
            <a href="{{route('agents.create')}}" class="btn btn-secondary btn-tool">
                <span class="fa-solid fa-plus"></span> &nbsp;{!! Lang::get('lang.create_an_agent') !!}
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php
        $agentQuery = App\User::with('workShift')->where('role', '!=', 'user');
        if ($selectedDeptId > 0) {
            $agentQuery->where('primary_dpt', '=', $selectedDeptId);
        }
        $user = $agentQuery->orderBy('id', 'ASC')->simplePaginate(10)->appends(request()->only('dept_id'));
        ?>
        <!-- Agent table -->
        {{-- Wrapped for small screens: 8 columns at width="100px" each add up to
             ~800px, so the bare table overflowed the document itself at 375px
             (no table-responsive wrapper meant the horizontal scrollbar showed
             up on the whole page, not just the table). table-responsive is the
             theme's own convention, already used in departments/index.blade.php
             and agent/helpdesk/user/index.blade.php. Desktop layout is unchanged. --}}
        <div class="table-responsive">
        <table class="table table-bordered dataTable overflow-hidden">
            <tr>
                <th>{{Lang::get('lang.name')}}</th>
                <th>{{Lang::get('lang.user_name')}}</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>{{Lang::get('lang.role')}}</th>
                <th>Project Role</th>
                <th>{{Lang::get('lang.status')}}</th>
                <th>Presence</th>
                <th>Last Login</th>
                <th>{{Lang::get('lang.group')}}</th>
                <th>{{Lang::get('lang.department')}}</th>
                <th>Assigned Team</th>
                <th>Shift</th>
                <th>{{Lang::get('lang.created')}}</th>
                <th>{{Lang::get('lang.action')}}</th>
            </tr>
            @foreach($user as $use)
            @if(in_array($use->role, ['admin', 'agent', 'director'], true))
            <tr>
                <td><a href="{{route('agents.edit', $use->id)}}"> {!! $use->first_name !!} {!! " ". $use->last_name !!}</a></td>
                <td><a href="{{route('agents.edit', $use->id)}}"> {!! $use->user_name !!}</a></td>
                <td>{{ $use->email ?: '-' }}</td>
                <td class="text-nowrap">
                    @if($use->mobile)
                        {{ $use->country_code ? '+' . $use->country_code . ' ' : '' }}{{ $use->mobile }}
                    @elseif($use->phone_number)
                        {{ $use->phone_number }}
                    @else
                        -
                    @endif
                </td>
                <?php
                if ($use->isSuperAdmin()) {
                    echo '<td class="text-nowrap"><span class="badge bg-danger">Super Admin</span></td>';
                } elseif ($use->role == 'admin') {
                    echo '<td class="text-nowrap"><button class="btn btn-success btn-xs">' . Lang::get('lang.admin') . '</button></td>';
                } elseif ($use->role == 'agent') {
                    echo '<td class="text-nowrap"><button class="btn btn-primary btn-xs">' . Lang::get('lang.agent') . '</button></td>';
                } elseif ($use->role == 'director') {
                    echo '<td class="text-nowrap"><span class="badge bg-dark">Director</span></td>';
                }
                ?>
                <td class="text-nowrap">
                    @if(($use->project_role ?? 'project_member') === 'project_admin')
                        <span class="badge bg-info text-dark">Project Admin</span>
                    @else
                        <span class="badge bg-light text-dark border">Project Member</span>
                    @endif
                </td>
                <td>
                    @if($use->active=='1')
                    <span style="color:green">{!! Lang::get('lang.active') !!}</span>
                    @else
                    <span style="color:red">{!! Lang::get('lang.inactive') !!}</span>
                    @endif
                    @if($use->isLoginLocked())
                    <span class="badge bg-danger ms-1">Locked</span>
                    @endif
                    <?php
                    $group = App\Model\helpdesk\Agent\Groups::whereId($use->assign_group)->first();
                    $department = App\Model\helpdesk\Agent\Department::whereId($use->primary_dpt)->first();
                    $assignedTeams = \Illuminate\Support\Facades\DB::table('team_assign_agent')
                        ->join('teams', 'teams.id', '=', 'team_assign_agent.team_id')
                        ->where('team_assign_agent.agent_id', $use->id)
                        ->pluck('teams.name')
                        ->implode(', ');
                    $presence = $use->presenceStatus();
                    $presenceBadge = $presence === 'On Vacation' ? 'bg-warning text-dark' : ($presence === 'Online' ? 'bg-success' : 'bg-secondary');
                    ?>
                </td>
                <td class="text-nowrap"><span class="badge {{ $presenceBadge }}">{{ $presence }}</span></td>
                <td class="text-nowrap small text-muted">
                    {{ $use->last_login_at ? \Carbon\Carbon::parse($use->last_login_at)->timezone('Asia/Kolkata')->format('d M Y H:i') : 'Never' }}
                </td>
                <td>{{ $group?->name ?? '-' }}</td>
                <td>{{ $department?->name ?? '-' }}</td>
                <td>{{ $assignedTeams ?: '-' }}</td>
                <td>
                    @if($use->workShift)
                        <div>{{ $use->workShift->name }}</div>
                        <small class="text-muted">{{ $use->workShift->country }} ({{ $use->workShift->start_time }}-{{ $use->workShift->end_time }})</small>
                    @else
                        -
                    @endif
                </td>
                <td class="text-nowrap">{{ UTC::usertimezone($use->created_at) }}</td>
                {{-- <td>{{$use->Lastlogin_at}}</td> --}}
                <td class="text-nowrap">
                    @php
                        $canDeleteAgent = (int) $use->id !== (int) Auth::id()
                            && ($use->role === 'agent' || Auth::user()?->isSuperAdmin());
                        $isLockedAgent = $use->isLoginLocked();
                        $canUnlockAgent = $isLockedAgent && (!$use->isSuperAdmin() || Auth::user()?->isSuperAdmin());
                    @endphp
                    <div class="d-inline-flex align-items-center gap-1">
                        <a href="{{route('agents.edit', $use->id)}}" class="btn btn-primary btn-xs"><i class="fa-solid fa-pen-to-square"> </i> {!! Lang::get('lang.edit') !!} </a>
                        @if($canUnlockAgent)
                        <form method="POST" action="{{ route('agents.unlock', [$use->id]) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-xs"><i class="fa-solid fa-unlock"></i> Unlock</button>
                        </form>
                        @endif
                        @if($canDeleteAgent)
                        {!! html()->form('DELETE', route('agents.destroy', [$use->id]))->attributes(['class' => 'd-inline'])->open() !!}
                        {!! html()->button(' <i class="fa-solid fa-trash"> </i> ' . Lang::get('lang.delete'))->class('btn btn-danger btn-xs')->attributes(['type' => 'submit', 'onclick' => 'return confirm("Permanently delete this agent? This cannot be undone.")']) !!}
                        {!! html()->closeModelForm() !!}
                        @endif
                    </div>
                </td>
            </tr>
            @endif
            @endforeach
        </table>
        </div>
        <div class="float-end">
            {!! $user->links() !!}
        </div>
    </div>
</div>
@stop
