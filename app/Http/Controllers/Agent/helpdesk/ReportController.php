<?php

namespace App\Http\Controllers\Agent\helpdesk;

// controllers
use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Manage\Help_topic;
use App\Model\helpdesk\Settings\Company;
use App\Model\helpdesk\Settings\System;
use App\Model\helpdesk\Ticket\Ticket_Status;
use App\Model\helpdesk\Ticket\Tickets;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Vsmoraes\Pdf\PdfFacade;

// classes

/**
 * ReportController
 * This controlleris used to fetch reports in the agent panel.
 *
 * @author      Ladybird <info@ladybirdweb.com>
 */
class ReportController extends Controller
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
     * Get the Report page.
     *
     * @return type view
     */
    public function index()
    {
        try {
            return view('themes.default1.agent.helpdesk.report.index');
        } catch (Exception $e) {
        }
    }

    /**
     * function to get help_topic graph.
     *
     * @param type $date111
     * @param type $date122
     * @param type $helptopic
     */
    public function chartdataHelptopic(Request $request, $date111 = '', $date122 = '', $helptopic = '')
    {
        $date11 = strtotime($date122);
        $date12 = strtotime($date111);
        $help_topic = $helptopic;
        $duration = $request->input('duration');
        if ($date11 && $date12 && $help_topic) {
            $date2 = $date12;
            $date1 = $date11;
            $duration = null;
            if ($request->input('open') == null || $request->input('closed') == null || $request->input('reopened') == null || $request->input('overdue') == null || $request->input('deleted') == null) {
                $duration = 'day';
            }
        } else {
            // generating current date
            $date2 = strtotime(date('Y-m-d'));
            $date3 = date('Y-m-d');
            $format = 'Y-m-d';
            // generating a date range of 1 month
            if ($request->input('duration') == 'day') {
                $date1 = strtotime(date($format, strtotime('-15 day'.$date3)));
            } elseif ($request->input('duration') == 'week') {
                $date1 = strtotime(date($format, strtotime('-69 days'.$date3)));
            } elseif ($request->input('duration') == 'month') {
                $date1 = strtotime(date($format, strtotime('-179 days'.$date3)));
            } else {
                $date1 = strtotime(date($format, strtotime('-30 days'.$date3)));
            }
//            $help_topic = Help_topic::where('status', '=', '1')->min('id');
        }

        $return = '';
        $last = '';
        $j = 0;
        $created1 = 0;
        $closed1 = 0;
        $reopened1 = 0;
        $inProgressStatusIds = Ticket_Status::where('state', 'open')->where('id', '>', 1)->pluck('id')->toArray();
        $in_progress = !empty($inProgressStatusIds)
            ? \DB::table('tickets')->where('help_topic_id', '=', $help_topic)->whereIn('status', $inProgressStatusIds)->count()
            : 0;

        for ($i = $date1; $i <= $date2; $i = $i + 86400) {
            $j++;
            $thisDate = date('Y-m-d', $i);
            $thisDate1 = date('jS F', $i);
            $open_array = [];
            $closed_array = [];
            $reopened_array = [];

            if ($request->input('open') || $request->input('closed') || $request->input('reopened')) {
                if ($request->input('open') && $request->input('open') == 'on') {
                    $created = \DB::table('tickets')->select('created_at')->where('help_topic_id', '=', $help_topic)->where('created_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $open_array = ['open' => $created];
                }
                if ($request->input('closed') && $request->input('closed') == 'on') {
                    $closed = \DB::table('tickets')->select('closed_at')->where('help_topic_id', '=', $help_topic)->where('closed_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $closed_array = ['closed' => $closed];
                }
                if ($request->input('reopened') && $request->input('reopened') == 'on') {
                    $reopened = \DB::table('tickets')->select('reopened_at')->where('help_topic_id', '=', $help_topic)->where('reopened_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $reopened_array = ['reopened' => $reopened];
                }
//                if ($request->input('overdue') && $request->input('overdue') == 'on') {
//                    $overdue = Tickets::where('status', '=', 1)->where('isanswered', '=', 0)->where('dept_id', '=', $dept->id)->orderBy('id', 'DESC')->get();
//                }
//                        $open_array = ['open'=>$created1];
//                        $closed_array = ['closed'=>$closed1];
//                        $reopened_array = ['reopened'=>$reopened1];
                $value = ['date' => $thisDate1];
//                        if($open_array) {
                $value = array_merge($value, $open_array);
                $value = array_merge($value, $closed_array);
                $value = array_merge($value, $reopened_array);
                $value = array_merge($value, ['inprogress' => $in_progress]);
//                        } else {
//                            $value = "";
//                        }
                $array = array_map('htmlentities', $value);
                $json = html_entity_decode(json_encode($array));
                $return .= $json.',';
            } else {
                if ($duration == 'week') {
                    $created = \DB::table('tickets')->select('created_at')->where('help_topic_id', '=', $help_topic)->where('created_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $created1 += $created;
                    $closed = \DB::table('tickets')->select('closed_at')->where('help_topic_id', '=', $help_topic)->where('closed_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $closed1 += $closed;
                    $reopened = \DB::table('tickets')->select('reopened_at')->where('help_topic_id', '=', $help_topic)->where('reopened_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $reopened1 += $reopened;
                    if ($j % 7 == 0) {
                        $open_array = ['open' => $created1];
                        $created1 = 0;
                        $closed_array = ['closed' => $closed1];
                        $closed1 = 0;
                        $reopened_array = ['reopened' => $reopened1];
                        $reopened1 = 0;
                        $value = ['date' => $thisDate1];
//                        if($open_array) {
                        $value = array_merge($value, $open_array);
                        $value = array_merge($value, $closed_array);
                        $value = array_merge($value, $reopened_array);
                        $value = array_merge($value, ['inprogress' => $in_progress]);
//                        } else {
//                            $value = "";
//                        }
                        $array = array_map('htmlentities', $value);
                        $json = html_entity_decode(json_encode($array));
                        $return .= $json.',';
                    }
                } elseif ($duration == 'month') {
                    $created_month = \DB::table('tickets')->select('created_at')->where('help_topic_id', '=', $help_topic)->where('created_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $created1 += $created_month;
                    $closed_month = \DB::table('tickets')->select('closed_at')->where('help_topic_id', '=', $help_topic)->where('closed_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $closed1 += $closed_month;
                    $reopened_month = \DB::table('tickets')->select('reopened_at')->where('help_topic_id', '=', $help_topic)->where('reopened_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $reopened1 += $reopened_month;
                    if ($j % 30 == 0) {
                        $open_array = ['open' => $created1];
                        $created1 = 0;
                        $closed_array = ['closed' => $closed1];
                        $closed1 = 0;
                        $reopened_array = ['reopened' => $reopened1];
                        $reopened1 = 0;
                        $value = ['date' => $thisDate1];

                        $value = array_merge($value, $open_array);
                        $value = array_merge($value, $closed_array);
                        $value = array_merge($value, $reopened_array);
                        $value = array_merge($value, ['inprogress' => $in_progress]);

                        $array = array_map('htmlentities', $value);
                        $json = html_entity_decode(json_encode($array));
                        $return .= $json.',';
                    }
                } else {
                    if ($request->input('default') == null) {
                        $help_topic = Help_topic::where('status', '=', '1')->min('id');
                    }
                    $created = \DB::table('tickets')->select('created_at')->where('help_topic_id', '=', $help_topic)->where('created_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $open_array = ['open' => $created];
                    $closed = \DB::table('tickets')->select('closed_at')->where('help_topic_id', '=', $help_topic)->where('closed_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $closed_array = ['closed' => $closed];
                    $reopened = \DB::table('tickets')->select('reopened_at')->where('help_topic_id', '=', $help_topic)->where('reopened_at', 'LIKE', '%'.$thisDate.'%')->count();
                    $reopened_array = ['reopened' => $reopened];
                    $openStatusDaily = \DB::table('tickets')->where('help_topic_id', '=', $help_topic)->where('created_at', 'LIKE', '%'.$thisDate.'%')->where('status', '=', 1)->count();
                    $inProgressDaily = !empty($inProgressStatusIds) ? \DB::table('tickets')->where('help_topic_id', '=', $help_topic)->where('created_at', 'LIKE', '%'.$thisDate.'%')->whereIn('status', $inProgressStatusIds)->count() : 0;
                    $overdueDaily = \DB::table('tickets')->where('help_topic_id', '=', $help_topic)->where('duedate', 'LIKE', '%'.$thisDate.'%')->where('duedate', '<', now()->format('Y-m-d H:i:s'))->whereIn('status', getStatusArray('open'))->count();
                    $unassignedDaily = \DB::table('tickets')->where('help_topic_id', '=', $help_topic)->where('created_at', 'LIKE', '%'.$thisDate.'%')->where(function ($q) {
                        $q->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
                    })->count();
                    if ($j % 1 == 0) {
                        $open_array = ['open' => $created];
                        $created = 0;
                        $closed_array = ['closed' => $closed];
                        $closed = 0;
                        $reopened_array = ['reopened' => $reopened];
                        $reopened = 0;
                        $value = ['date' => $thisDate1];
                        if ($request->input('default') == null) {
                            $value = array_merge($value, $open_array);
                            $value = array_merge($value, $closed_array);
                            $value = array_merge($value, $reopened_array);
                            $value = array_merge($value, [
                                'inprogress'        => $in_progress,
                                'open_status'       => $openStatusDaily,
                                'in_progress_daily' => $inProgressDaily,
                                'overdue_daily'     => $overdueDaily,
                                'unassigned_daily'  => $unassignedDaily,
                            ]);
                        } else {
                            if ($duration == null) {
                                if ($request->input('open') == 'on') {
                                    $value = array_merge($value, $open_array);
                                }
                                if ($request->input('closed') == 'on') {
                                    $value = array_merge($value, $closed_array);
                                }
                                if ($request->input('reopened') == 'on') {
                                    $value = array_merge($value, $reopened_array);
                                }
                            } else {
                                $value = array_merge($value, $open_array);
                                $value = array_merge($value, $closed_array);
                                $value = array_merge($value, $reopened_array);
                                $value = array_merge($value, ['inprogress' => $in_progress]);
                            }
                        }

//                        } else {
//                            $value = "";
//                        }
                        $array = array_map('htmlentities', $value);
                        $json = html_entity_decode(json_encode($array));
                        $return .= $json.',';
                    }
                }
            }

//            $value = ['date' => $thisDate];
//            if($open_array) {
//                $value = array_merge($value,$open_array);
//            }
//            if($closed_array) {
//                $value = array_merge($value,$closed_array);
//            }
//            if($reopened_array) {
//                $value = array_merge($value,$reopened_array);
//            }
        }
        $last = rtrim($return, ',');

        return '['.$last.']';
    }

    public function summary(Request $request)
    {
        return response()->json($this->buildReportSummary($request));
    }

    public function helptopicPdf(Request $request)
    {
        $table_datas = json_decode($request->input('pdf_form')) ?: [];
        $table_help_topic = json_decode($request->input('pdf_form_help_topic'));
        $summary = $this->buildReportSummary($request);
        $company = Company::where('id', '=', '1')->first();
        $system = System::where('id', '=', '1')->first();
        $logoDataUri = $this->resolveCompanyLogoDataUri($company);

        $html = view('themes.default1.agent.helpdesk.report.pdf', compact(
            'table_datas',
            'table_help_topic',
            'summary',
            'company',
            'system',
            'logoDataUri'
        ))->render();
        $html1 = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');

        return PdfFacade::load($html1)->show(false, false, false);
    }

    private function buildReportSummary(Request $request): array
    {
        $user = Auth::user();
        $deptId = $request->input('department_id');
        $allowedDeptIds = [];
        if ($user && $user->role === 'agent') {
            $deptId = $user->primary_dpt;
        } elseif ($user && $user->isDirector()) {
            $allowedDeptIds = $user->directorDepartmentIds();
            if (!empty($allowedDeptIds) && !empty($deptId) && $deptId !== 'all' && !in_array((int) $deptId, $allowedDeptIds, true)) {
                $deptId = 'all';
            }
        }
        $helpTopicId = $request->input('help_topic_id');
        $filterUserId = $request->input('user_id');
        $priorityId = $request->input('priority_id', 'all');
        $statusFilter = $request->input('status_filter', 'all');

        $startRaw = $request->input('start_date');
        $endRaw = $request->input('end_date');
        $startAt = $this->parseReportDate($startRaw, true) ?? Carbon::now('Asia/Kolkata')->subDays(29)->startOfDay();
        $endAt = $this->parseReportDate($endRaw, false) ?? Carbon::now('Asia/Kolkata')->endOfDay();

        return self::computeSummaryData($deptId, $helpTopicId, $filterUserId, $startAt, $endAt, $allowedDeptIds, $priorityId, $statusFilter);
    }

    /**
     * Compute Ticket Status KPIs and User-Wise Breakdown for web reports, PDFs, and scheduled emails.
     */
    public static function computeSummaryData($deptId = 'all', $helpTopicId = 'all', $filterUserId = 'all', ?Carbon $startAt = null, ?Carbon $endAt = null, array $allowedDeptIds = [], $priorityId = 'all', $statusFilter = 'all'): array
    {
        $startAt = $startAt ?? Carbon::now('Asia/Kolkata')->subDays(29)->startOfDay();
        $endAt = $endAt ?? Carbon::now('Asia/Kolkata')->endOfDay();

        $openStatusIds = getStatusArray('open');
        $closedStatusIds = getStatusArray('closed');
        $inProgressStatusIds = Ticket_Status::where('state', 'open')->where('id', '>', 1)->pluck('id')->toArray();

        $baseQuery = function () use ($deptId, $helpTopicId, $filterUserId, $allowedDeptIds, $priorityId, $statusFilter, $openStatusIds, $closedStatusIds, $inProgressStatusIds) {
            $q = Tickets::query();
            if (!empty($allowedDeptIds)) {
                $q->whereIn('dept_id', $allowedDeptIds);
            }
            if (!empty($deptId) && $deptId !== 'all') {
                $q->where('dept_id', '=', (int) $deptId);
            }
            if (!empty($helpTopicId) && $helpTopicId !== 'all') {
                $q->where('help_topic_id', '=', (int) $helpTopicId);
            }
            if (!empty($priorityId) && $priorityId !== 'all') {
                $q->where('priority_id', '=', (int) $priorityId);
            }
            if (!empty($statusFilter) && $statusFilter !== 'all') {
                switch ($statusFilter) {
                    case 'open':
                        $q->where('status', '=', 1);
                        break;
                    case 'in_progress':
                        if (!empty($inProgressStatusIds)) {
                            $q->whereIn('status', $inProgressStatusIds);
                        } else {
                            $q->whereRaw('1 = 0');
                        }
                        break;
                    case 'overdue':
                        scopeTicketsOverdue($q->whereIn('status', $openStatusIds));
                        break;
                    case 'due_today':
                        scopeTicketsDueToday($q->whereIn('status', $openStatusIds));
                        break;
                    case 'unassigned':
                        $q->whereIn('status', $openStatusIds)->where(function ($uq) {
                            $uq->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
                        });
                        break;
                    case 'closed':
                        $q->whereIn('status', $closedStatusIds);
                        break;
                }
            }
            if (!empty($filterUserId) && $filterUserId !== 'all') {
                if ($filterUserId === 'unassigned') {
                    $q->where(function ($uq) {
                        $uq->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
                    });
                } else {
                    $q->where('assigned_to', '=', (int) $filterUserId);
                }
            }

            return $q;
        };

        $openCount = $baseQuery()->where('status', '=', 1)->count();
        $inProgressCount = !empty($inProgressStatusIds)
            ? $baseQuery()->whereIn('status', $inProgressStatusIds)->count()
            : 0;
        $overdueCount = scopeTicketsOverdue($baseQuery()->whereIn('status', $openStatusIds))->count();
        $dueTodayCount = scopeTicketsDueToday($baseQuery()->whereIn('status', $openStatusIds))->count();
        $unassignedCount = $baseQuery()->whereIn('status', $openStatusIds)->where(function ($uq) {
            $uq->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
        })->count();
        $createdCount = $baseQuery()
            ->whereBetween('created_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
            ->count();
        $closedCount = $baseQuery()
            ->whereIn('status', $closedStatusIds)
            ->whereBetween('closed_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
            ->count();
        $reopenedCount = $baseQuery()
            ->whereBetween('reopened_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
            ->count();

        $agentsQuery = User::whereIn('role', ['admin', 'agent'])
            ->where('active', '=', 1)
            ->orderBy('first_name');
        if (!empty($deptId) && $deptId !== 'all') {
            $agentsQuery->where('primary_dpt', '=', (int) $deptId);
        }
        if (!empty($filterUserId) && $filterUserId !== 'all' && $filterUserId !== 'unassigned') {
            $agentsQuery->where('id', '=', (int) $filterUserId);
        }
        $agents = $agentsQuery->get();
        $deptNames = Department::pluck('name', 'id')->toArray();

        $userRows = [];
        foreach ($agents as $agent) {
            $aq = fn () => $baseQuery()->where('assigned_to', '=', $agent->id);
            $uOpen = $aq()->where('status', '=', 1)->count();
            $uInProg = !empty($inProgressStatusIds) ? $aq()->whereIn('status', $inProgressStatusIds)->count() : 0;
            $uOverdue = scopeTicketsOverdue($aq()->whereIn('status', $openStatusIds))->count();
            $uDueToday = scopeTicketsDueToday($aq()->whereIn('status', $openStatusIds))->count();
            $uClosed = $aq()->whereIn('status', $closedStatusIds)
                ->whereBetween('closed_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
                ->count();
            $uTotal = $uOpen + $uInProg + $uClosed;

            $userRows[] = [
                'name'        => trim($agent->first_name . ' ' . $agent->last_name) ?: $agent->user_name,
                'department'  => $deptNames[$agent->primary_dpt] ?? '-',
                'open'        => $uOpen,
                'in_progress' => $uInProg,
                'overdue'     => $uOverdue,
                'due_today'   => $uDueToday,
                'closed'      => $uClosed,
                'total'       => $uTotal,
            ];
        }

        if (empty($filterUserId) || $filterUserId === 'all' || $filterUserId === 'unassigned') {
            $uq = fn () => $baseQuery()->where(function ($q) {
                $q->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
            });
            $unOpen = $uq()->where('status', '=', 1)->count();
            $unInProg = !empty($inProgressStatusIds) ? $uq()->whereIn('status', $inProgressStatusIds)->count() : 0;
            $unOverdue = scopeTicketsOverdue($uq()->whereIn('status', $openStatusIds))->count();
            $unDueToday = scopeTicketsDueToday($uq()->whereIn('status', $openStatusIds))->count();
            $unClosed = $uq()->whereIn('status', $closedStatusIds)
                ->whereBetween('closed_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
                ->count();
            $unTotal = $unOpen + $unInProg + $unClosed;
            if ($unTotal > 0 || $filterUserId === 'unassigned') {
                $userRows[] = [
                    'name'        => 'Unassigned',
                    'department'  => (!empty($deptId) && $deptId !== 'all') ? ($deptNames[(int) $deptId] ?? '-') : 'All',
                    'open'        => $unOpen,
                    'in_progress' => $unInProg,
                    'overdue'     => $unOverdue,
                    'due_today'   => $unDueToday,
                    'closed'      => $unClosed,
                    'total'       => $unTotal,
                ];
            }
        }

        $deptLabel = (!empty($deptId) && $deptId !== 'all') ? ($deptNames[(int) $deptId] ?? 'Selected') : 'All Departments';
        $topicLabel = (!empty($helpTopicId) && $helpTopicId !== 'all')
            ? (Help_topic::where('id', '=', (int) $helpTopicId)->value('topic') ?: 'Selected')
            : 'All Help Topics';
        $userLabel = 'All Agents';
        if ($filterUserId === 'unassigned') {
            $userLabel = 'Unassigned';
        } elseif (!empty($filterUserId) && $filterUserId !== 'all') {
            $uObj = User::find((int) $filterUserId);
            $userLabel = $uObj ? (trim($uObj->first_name . ' ' . $uObj->last_name) ?: $uObj->user_name) : 'Selected';
        }

        $targetDeptsQuery = Department::orderBy('name');
        if (!empty($allowedDeptIds)) {
            $targetDeptsQuery->whereIn('id', $allowedDeptIds);
        }
        if (!empty($deptId) && $deptId !== 'all') {
            $targetDeptsQuery->where('id', '=', (int) $deptId);
        }
        $targetDepts = $targetDeptsQuery->get();

        $departmentSections = [];
        foreach ($targetDepts as $dObj) {
            $dId = (int) $dObj->id;
            $dBase = function () use ($baseQuery, $dId) {
                return $baseQuery()->where('dept_id', '=', $dId);
            };
            $dCounts = [
                'open'        => $dBase()->where('status', '=', 1)->count(),
                'in_progress' => !empty($inProgressStatusIds) ? $dBase()->whereIn('status', $inProgressStatusIds)->count() : 0,
                'overdue'     => scopeTicketsOverdue($dBase()->whereIn('status', $openStatusIds))->count(),
                'due_today'   => scopeTicketsDueToday($dBase()->whereIn('status', $openStatusIds))->count(),
                'created'     => $dBase()->whereBetween('created_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])->count(),
                'closed'      => $dBase()->whereIn('status', $closedStatusIds)->whereBetween('closed_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])->count(),
                'reopened'    => $dBase()->whereBetween('reopened_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])->count(),
            ];
            $dCounts['total'] = $dCounts['open'] + $dCounts['in_progress'] + $dCounts['closed'];

            $dUserRows = [];
            $deptAgentIds = $dBase()->where('assigned_to', '>', 0)->distinct()->pluck('assigned_to')->toArray();
            foreach ($agents as $agent) {
                $isHome = ((int) $agent->primary_dpt === $dId);
                $hasTicketsHere = in_array((int) $agent->id, array_map('intval', $deptAgentIds), true);
                if (!$isHome && !$hasTicketsHere) {
                    continue;
                }
                $aq = fn () => $dBase()->where('assigned_to', '=', $agent->id);
                $uOpen = $aq()->where('status', '=', 1)->count();
                $uInProg = !empty($inProgressStatusIds) ? $aq()->whereIn('status', $inProgressStatusIds)->count() : 0;
                $uOverdue = scopeTicketsOverdue($aq()->whereIn('status', $openStatusIds))->count();
                $uDueToday = scopeTicketsDueToday($aq()->whereIn('status', $openStatusIds))->count();
                $uClosed = $aq()->whereIn('status', $closedStatusIds)
                    ->whereBetween('closed_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
                    ->count();
                $uTotal = $uOpen + $uInProg + $uClosed;
                if (!$isHome && $uTotal === 0) {
                    continue;
                }
                $dUserRows[] = [
                    'name'        => trim($agent->first_name . ' ' . $agent->last_name) ?: $agent->user_name,
                    'department'  => $dObj->name,
                    'open'        => $uOpen,
                    'in_progress' => $uInProg,
                    'overdue'     => $uOverdue,
                    'due_today'   => $uDueToday,
                    'closed'      => $uClosed,
                    'total'       => $uTotal,
                ];
            }

            if (empty($filterUserId) || $filterUserId === 'all' || $filterUserId === 'unassigned') {
                $duq = fn () => $dBase()->where(function ($q) {
                    $q->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
                });
                $duOpen = $duq()->where('status', '=', 1)->count();
                $duInProg = !empty($inProgressStatusIds) ? $duq()->whereIn('status', $inProgressStatusIds)->count() : 0;
                $duOverdue = scopeTicketsOverdue($duq()->whereIn('status', $openStatusIds))->count();
                $duDueToday = scopeTicketsDueToday($duq()->whereIn('status', $openStatusIds))->count();
                $duClosed = $duq()->whereIn('status', $closedStatusIds)->count();
                $duTotal = $duOpen + $duInProg + $duClosed;
                if ($duTotal > 0 || $filterUserId === 'unassigned') {
                    $dUserRows[] = [
                        'name'        => 'Unassigned',
                        'department'  => $dObj->name,
                        'open'        => $duOpen,
                        'in_progress' => $duInProg,
                        'overdue'     => $duOverdue,
                        'due_today'   => $duDueToday,
                        'closed'      => $duClosed,
                        'total'       => $duTotal,
                    ];
                }
            }

            if (count($dUserRows) > 0 || array_sum($dCounts) > 0) {
                $departmentSections[] = [
                    'department_id'   => $dId,
                    'department_name' => $dObj->name,
                    'counts'          => $dCounts,
                    'user_rows'       => $dUserRows,
                ];
            }
        }

        $priorityRows = [];
        foreach (\App\Model\helpdesk\Ticket\Ticket_Priority::orderBy('priority_id')->get() as $prio) {
            $pq = fn () => $baseQuery()->where('priority_id', '=', $prio->priority_id);
            $pOpen = $pq()->where('status', '=', 1)->count();
            $pInProg = !empty($inProgressStatusIds) ? $pq()->whereIn('status', $inProgressStatusIds)->count() : 0;
            $pOverdue = scopeTicketsOverdue($pq()->whereIn('status', $openStatusIds))->count();
            $pDueToday = scopeTicketsDueToday($pq()->whereIn('status', $openStatusIds))->count();
            $pUnassigned = $pq()->whereIn('status', $openStatusIds)->where(function ($uq) {
                $uq->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
            })->count();
            $pClosed = $pq()->whereIn('status', $closedStatusIds)
                ->whereBetween('closed_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
                ->count();
            $priorityRows[] = [
                'id'          => (int) $prio->priority_id,
                'name'        => ucfirst((string) ($prio->priority_desc ?: $prio->priority)),
                'color'       => $prio->priority_color ?: '#64748b',
                'open'        => $pOpen,
                'in_progress' => $pInProg,
                'overdue'     => $pOverdue,
                'due_today'   => $pDueToday,
                'unassigned'  => $pUnassigned,
                'closed'      => $pClosed,
                'total'       => $pOpen + $pInProg + $pClosed,
            ];
        }

        return [
            'filters' => [
                'department'  => $deptLabel,
                'help_topic'  => $topicLabel,
                'user'        => $userLabel,
                'start_date'  => $startAt->format('d M Y'),
                'end_date'    => $endAt->format('d M Y'),
                'generated'   => Carbon::now('Asia/Kolkata')->format('d M Y H:i') . ' IST',
            ],
            'counts' => [
                'open'        => $openCount,
                'in_progress' => $inProgressCount,
                'overdue'     => $overdueCount,
                'due_today'   => $dueTodayCount,
                'unassigned'  => $unassignedCount,
                'created'     => $createdCount,
                'closed'      => $closedCount,
                'reopened'    => $reopenedCount,
                'total'       => $openCount + $inProgressCount + $closedCount,
            ],
            'user_rows'           => $userRows,
            'department_sections' => $departmentSections,
            'priority_rows'       => $priorityRows,
        ];
    }

    private function parseReportDate(?string $raw, bool $startOfDay): ?Carbon
    {
        if (empty($raw)) {
            return null;
        }
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, trim($raw), 'Asia/Kolkata');
                if ($dt) {
                    return $startOfDay ? $dt->startOfDay() : $dt->endOfDay();
                }
            } catch (\Throwable $e) {
            }
        }

        return null;
    }

    private function resolveCompanyLogoDataUri(?Company $company): ?string
    {
        $candidates = [];
        if ($company && !empty($company->logo)) {
            $candidates[] = public_path('uploads/company/' . $company->logo);
            $candidates[] = public_path('lb-faveo/media/images/' . $company->logo);
        }
        $candidates[] = public_path('lb-faveo/media/images/logo.png');

        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif'         => 'image/gif',
                    'svg'         => 'image/svg+xml',
                    default       => 'image/png',
                };
                $data = @file_get_contents($path);
                if ($data !== false) {
                    return 'data:' . $mime . ';base64,' . base64_encode($data);
                }
            }
        }

        return null;
    }
}
