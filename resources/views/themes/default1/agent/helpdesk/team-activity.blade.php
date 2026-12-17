@extends('themes.default1.agent.layout.agent')

@section('PageHeader')
<h3>Team Activity &amp; Login Monitor</h3>
@stop

@section('content')
<div class="card card-light">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0"><i class="fa-solid fa-user-clock"></i> Agent Presence &amp; Last Login</h3>
        <small class="text-muted">Visible only to Admins, Directors, Department Managers &amp; Team Leads</small>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Presence</th>
                    <th>Last Login</th>
                    <th>Last Active</th>
                    <th>Vacation Window</th>
                    <th>Backup Agent</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agents as $ag)
                    @php
                        $presence = $ag->presenceStatus();
                        $badge = $presence === 'On Vacation'
                            ? 'bg-warning text-dark'
                            : ($presence === 'Online' ? 'bg-success' : 'bg-secondary');
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ trim($ag->first_name . ' ' . $ag->last_name) ?: $ag->user_name }}</td>
                        <td class="text-capitalize">{{ $ag->isSuperAdmin() ? 'Super Admin' : $ag->role }}</td>
                        <td>{{ $deptNames[$ag->primary_dpt] ?? '-' }}</td>
                        <td><span class="badge {{ $badge }}">{{ $presence }}</span></td>
                        <td>{{ $ag->last_login_at ? \Carbon\Carbon::parse($ag->last_login_at)->timezone('Asia/Kolkata')->format('d M Y H:i') . ' IST' : 'Never' }}</td>
                        <td>{{ $ag->last_seen_at ? \Carbon\Carbon::parse($ag->last_seen_at)->diffForHumans() : 'Offline' }}</td>
                        <td>
                            @if($ag->vacation_start_date || $ag->vacation_end_date)
                                {{ $ag->vacation_start_date ?: '?' }} &rarr; {{ $ag->vacation_end_date ?: '?' }}
                            @elseif($ag->vacation_mode)
                                Manual On Leave
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $ag->backup_agent_id ? ($backupNames[$ag->backup_agent_id] ?? '-') : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">No agents found in your scope.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@stop
