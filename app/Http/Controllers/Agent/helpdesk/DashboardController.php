<?php

namespace App\Http\Controllers\Agent\helpdesk;

// controllers
use App\Http\Controllers\Controller;
// models
use App\User;
// classes
use Auth;
use DB;
use Exception;
use View;

/**
 * DashboardController
 * This controlleris used to fetch dashboard in the agent panel.
 *
 * @author      Ladybird <info@ladybirdweb.com>
 */
class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     * constructor to check
     * 1. authentication
     * 2. user roles
     * 3. roles must be agent.
     *
     * @return void
     */
    public function __construct()
    {
        // checking for authentication
        $this->middleware('auth');
        // checking if the role is agent
        $this->middleware('role.agent');
    }

    /**
     * Get the dashboard page.
     *
     * @return type view
     */
    public function index()
    {
        $user = \Auth::user();
        $deptId = 'all';
        $allowedDeptIds = [];
        if ($user && $user->role === 'agent') {
            $deptId = $user->primary_dpt ?: 'all';
        } elseif ($user && method_exists($user, 'isDirector') && $user->isDirector()) {
            $allowedDeptIds = $user->directorDepartmentIds();
        }
        $dashboardSummary = ReportController::computeSummaryData($deptId, 'all', 'all', null, null, $allowedDeptIds);

        return View::make('themes.default1.agent.helpdesk.dashboard.dashboard', compact('dashboardSummary'));
    }

    /**
     * Fetching dashboard graph data to implement graph.
     *
     * @return type Json
     */
    public function ChartData($date111 = '', $date122 = '')
    {
        $date11 = strtotime($date122);
        $date12 = strtotime($date111);
        if ($date11 && $date12) {
            $date2 = $date12;
            $date1 = $date11;
        } else {
            // generating current date
            $date2 = strtotime(date('Y-m-d'));
            $date3 = date('Y-m-d');
            $format = 'Y-m-d';
            // generating a date range of 1 month
            $date1 = strtotime(date($format, strtotime('-1 month'.$date3)));
        }
        $startStr = date('Y-m-d 00:00:00', $date1);
        $endStr = date('Y-m-d 23:59:59', $date2);
        $authUser = \Auth::user();
        $dirDeptIds = ($authUser && $authUser->isDirector()) ? $authUser->directorDepartmentIds() : [];

        $createdQ = \DB::table('tickets')
            ->select(\DB::raw('DATE(created_at) as d'), \DB::raw('COUNT(*) as cnt'))
            ->whereBetween('created_at', [$startStr, $endStr]);
        $closedQ = \DB::table('tickets')
            ->select(\DB::raw('DATE(closed_at) as d'), \DB::raw('COUNT(*) as cnt'))
            ->whereBetween('closed_at', [$startStr, $endStr]);
        $reopenedQ = \DB::table('tickets')
            ->select(\DB::raw('DATE(reopened_at) as d'), \DB::raw('COUNT(*) as cnt'))
            ->whereBetween('reopened_at', [$startStr, $endStr]);
        if (!empty($dirDeptIds)) {
            $createdQ->whereIn('dept_id', $dirDeptIds);
            $closedQ->whereIn('dept_id', $dirDeptIds);
            $reopenedQ->whereIn('dept_id', $dirDeptIds);
        }

        $createdByDate = $createdQ->groupBy(\DB::raw('DATE(created_at)'))->pluck('cnt', 'd');
        $closedByDate = $closedQ->groupBy(\DB::raw('DATE(closed_at)'))->pluck('cnt', 'd');
        $reopenedByDate = $reopenedQ->groupBy(\DB::raw('DATE(reopened_at)'))->pluck('cnt', 'd');

        $rows = [];
        for ($i = $date1; $i <= $date2; $i = $i + 86400) {
            $thisDate = date('Y-m-d', $i);
            $rows[] = [
                'date'     => $thisDate,
                'open'     => (string) ($createdByDate[$thisDate] ?? 0),
                'closed'   => (string) ($closedByDate[$thisDate] ?? 0),
                'reopened' => (string) ($reopenedByDate[$thisDate] ?? 0),
            ];
        }

        return json_encode($rows);

        // $ticketlist = DB::table('tickets')
        //     ->select(DB::raw('MONTH(updated_at) as month'),DB::raw('SUM(CASE WHEN status = 3 THEN 1 ELSE 0 END) as closed'),DB::raw('SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as reopened'),DB::raw('SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as open'),DB::raw('SUM(CASE WHEN status = 5 THEN 1 ELSE 0 END) as deleted'),
        //         DB::raw('count(*) as totaltickets'))
        //     ->groupBy('month')
        //     ->orderBy('month', 'asc')
        //     ->get();
        // return $ticketlist;
    }

    public function userChartData($id, $date111 = '', $date122 = '')
    {
        $date11 = strtotime($date122);
        $date12 = strtotime($date111);
        if ($date11 && $date12) {
            $date2 = $date12;
            $date1 = $date11;
        } else {
            // generating current date
            $date2 = strtotime(date('Y-m-d'));
            $date3 = date('Y-m-d');
            $format = 'Y-m-d';
            // generating a date range of 1 month
            $date1 = strtotime(date($format, strtotime('-1 month'.$date3)));
        }
        $return = '';
        $last = '';
        for ($i = $date1; $i <= $date2; $i = $i + 86400) {
            $thisDate = date('Y-m-d', $i);
            $user = User::whereId($id)->first();
            if ($user->role == 'user') {
                $created = \DB::table('tickets')->select('created_at')->where('user_id', '=', $id)->where('created_at', 'LIKE', '%'.$thisDate.'%')->count();
                $closed = \DB::table('tickets')->select('closed_at')->where('user_id', '=', $id)->where('closed_at', 'LIKE', '%'.$thisDate.'%')->count();
                $reopened = \DB::table('tickets')->select('reopened_at')->where('user_id', '=', $id)->where('reopened_at', 'LIKE', '%'.$thisDate.'%')->count();
            } else {
                $created = \DB::table('tickets')->select('created_at')->where('assigned_to', '=', $id)->where('created_at', 'LIKE', '%'.$thisDate.'%')->count();
                $closed = \DB::table('tickets')->select('closed_at')->where('assigned_to', '=', $id)->where('closed_at', 'LIKE', '%'.$thisDate.'%')->count();
                $reopened = \DB::table('tickets')->select('reopened_at')->where('assigned_to', '=', $id)->where('reopened_at', 'LIKE', '%'.$thisDate.'%')->count();
            }
            $value = ['date' => $thisDate, 'open' => $created, 'closed' => $closed, 'reopened' => $reopened];
            $array = array_map('htmlentities', $value);
            $json = html_entity_decode(json_encode($array));
            $return .= $json.',';
        }
        $last = rtrim($return, ',');
        $users = User::whereId($id)->first();

        return '['.$last.']';

        // $ticketlist = DB::table('tickets')
        //     ->select(DB::raw('MONTH(updated_at) as month'),DB::raw('SUM(CASE WHEN status = 3 THEN 1 ELSE 0 END) as closed'),DB::raw('SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as reopened'),DB::raw('SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as open'),DB::raw('SUM(CASE WHEN status = 5 THEN 1 ELSE 0 END) as deleted'),
        //         DB::raw('count(*) as totaltickets'))
        //     ->groupBy('month')
        //     ->orderBy('month', 'asc')
        //     ->get();
        // return $ticketlist;
    }
}
