<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Agent\Teams;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TeamActivityController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role.agent']);
    }

    public function index()
    {
        $viewer = Auth::user();
        if (!$viewer instanceof User) {
            abort(403);
        }

        $isAdmin = $viewer->role === 'admin';
        $isDirector = $viewer->isDirector();
        $isLead = $viewer->isTeamOrDeptLead();

        if (!$isAdmin && !$isDirector && !$isLead) {
            abort(403, 'Only Admins, Directors, Department Managers, or Team Leads can view team login activity.');
        }

        $agentsQuery = User::whereIn('role', ['admin', 'agent', 'director'])
            ->where('active', '=', 1)
            ->orderBy('first_name');

        if ($isDirector) {
            $dirDepts = $viewer->directorDepartmentIds();
            if (!empty($dirDepts)) {
                $agentsQuery->whereIn('primary_dpt', $dirDepts);
            }
        } elseif (!$isAdmin) {
            $managedDeptIds = Department::where('manager', '=', $viewer->id)->pluck('id')->toArray();
            $leadTeamIds = Teams::where('team_lead', '=', $viewer->id)->pluck('id')->toArray();
            $teamMemberIds = !empty($leadTeamIds)
                ? DB::table('team_assign_agent')->whereIn('team_id', $leadTeamIds)->pluck('agent_id')->toArray()
                : [];

            $agentsQuery->where(function ($q) use ($managedDeptIds, $teamMemberIds, $viewer) {
                $q->where('id', '=', $viewer->id);
                if (!empty($managedDeptIds)) {
                    $q->orWhereIn('primary_dpt', $managedDeptIds);
                }
                if (!empty($teamMemberIds)) {
                    $q->orWhereIn('id', $teamMemberIds);
                }
            });
        }

        $agents = $agentsQuery->get();
        $deptNames = Department::pluck('name', 'id')->toArray();
        $backupNames = User::whereIn('id', $agents->pluck('backup_agent_id')->filter()->unique()->toArray())
            ->get()
            ->mapWithKeys(fn ($u) => [$u->id => trim($u->first_name . ' ' . $u->last_name) ?: $u->user_name])
            ->toArray();

        return view('themes.default1.agent.helpdesk.team-activity', compact('agents', 'deptNames', 'backupNames'));
    }
}
