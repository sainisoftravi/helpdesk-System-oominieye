@extends('themes.default1.agent.layout.agent')

@section('sidebar')
<li class="nav-header">{!! Lang::get('lang.Report') !!}</li>
<li class="nav-item">
    <a href="" class="nav-link active">
        <i class="nav-icon fa-solid fa-chart-area"></i> <p>{!! Lang::get('lang.help_topic') !!}</p>
    </a>
</li>
@stop 

@section('Report')
class="nav-link active"
@stop

@section('dashboard-bar')
active
@stop

@section('PageHeader')
<h3>{!! Lang::get('lang.report') !!}</h3>
@stop

@section('dashboard')
class="active"
@stop

@section('content')
<!-- check whether success or not -->
{{-- Success message --}}
@if(Session::has('success'))
<div class="alert alert-success alert-dismissible">
    <i class="fa-solid  fa-circle-check"></i>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('success')}}
</div>
@endif
{{-- failure message --}}
@if(Session::has('fails'))
<div class="alert alert-danger alert-dismissible">
    <i class="fa-solid fa-ban"></i>
    <b>{!! Lang::get('lang.alert') !!}!</b>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
    {{Session::get('fails')}}
</div>
@endif

<div class="card card-light">
    
    <div class="card-header">
        <h3 class="card-title">{!! Lang::get('lang.help_topic') !!}</h3>
    </div>
    
    <div class="card-body">
        
        <form id="foo">
            <input type="hidden" name="duration" value="" id="duration">
            <input type="hidden" name="default" value="false" id="default">
         
            <div  class="mb-3">
         
                <div class="row g-2 align-items-end mb-2">
                    <div class='col-sm-2'>
                        <label for="report_department" class="form-label mb-1">Department</label>
                        <?php
                            $reportUser = Auth::user();
                            $dirDepts = ($reportUser && $reportUser->isDirector()) ? $reportUser->directorDepartmentIds() : [];
                            $reportDeptsQuery = App\Model\helpdesk\Agent\Department::orderBy('name');
                            if (!empty($dirDepts)) {
                                $reportDeptsQuery->whereIn('id', $dirDepts);
                            }
                            $reportDepts = $reportDeptsQuery->get(['id', 'name']);
                        ?>
                        <select name="department_id" id="report_department" class="form-select form-select-sm" {{ ($reportUser && $reportUser->role === 'agent') ? 'disabled' : '' }}>
                            @if(!$reportUser || in_array($reportUser->role, ['admin', 'director'], true))
                            <option value="all">All Departments</option>
                            @endif
                            @foreach($reportDepts as $dept)
                            <option value="{{ $dept->id }}" {{ ($reportUser && $reportUser->role === 'agent' && (int) $reportUser->primary_dpt === (int) $dept->id) ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class='col-sm-2'>
                        {!! html()->label(Lang::get('lang.help_topic'), 'helptopic')->class('form-label mb-1') !!}
                        <select name="help_topic" id="help_topic" class="form-select form-select-sm">
                            <?php $helptopics = App\Model\helpdesk\Manage\Help_topic::where('status', '=', '1')->get([ 'id', 'topic']); ?>
                            @foreach($helptopics as $helptopic)
                            <option value="{!! $helptopic->id !!}">{!! $helptopic->topic !!}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class='col-sm-2'>
                        <label for="report_user" class="form-label mb-1">Agent / User</label>
                        <?php
                            $reportAgents = App\User::whereIn('role', ['admin', 'agent'])->where('active', 1)->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'user_name', 'primary_dpt']);
                        ?>
                        <select name="user_id" id="report_user" class="form-select form-select-sm">
                            <option value="all">All Agents</option>
                            <option value="unassigned">Unassigned</option>
                            @foreach($reportAgents as $ag)
                            <option value="{{ $ag->id }}" data-dept="{{ $ag->primary_dpt }}">{{ trim($ag->first_name . ' ' . $ag->last_name) ?: $ag->user_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class='col-sm-2 position-relative' id="start_date">
                        {!! html()->label(Lang::get('lang.start_date').':', 'date')->class('form-label mb-1') !!}
                        {!! html()->text('start_date', null)->class('form-control form-control-sm')->id('datepicker4') !!}
                    </div>
                    <?php
                    $start_date = App\Model\helpdesk\Ticket\Tickets::where('id', '=', '1')->first();
                    if ($start_date != null) {
                        $created_date = $start_date->created_at;
                        $created_date = explode(' ', $created_date);
                        $created_date = $created_date[0];
                        $start_date = date("m/d/Y", strtotime($created_date . ' -1 months'));
                    } else {
                        $start_date = date("m/d/Y", strtotime(date("m/d/Y") . ' -1 months'));
                    }
                    ?>
                    <script type="text/javascript">
                        $(function() {
                            var timestring1 = "{!! $start_date !!}";
                            var timestring2 = "{!! date('m/d/Y') !!}";
                            $('#datepicker4').datetimepicker({
                                format: 'DD/MM/YYYY',
                                minDate: moment(timestring1).startOf('day'),
                                maxDate: moment(timestring2).startOf('day'),
                                widgetParent: '#start_date',
                                widgetPositioning: { horizontal: 'left', vertical: 'bottom' }
                            });
                        });
                    </script>

                    <div class='col-sm-2 position-relative' id="end_date">
                        {!! html()->label(Lang::get('lang.end_date').':', 'start_time')->class('form-label mb-1') !!}
                        {!! html()->text('end_date', null)->class('form-control form-control-sm')->id('datetimepicker3') !!}
                    </div>
                    <script type="text/javascript">
                        $(function() {
                            var timestring1 = "{!! $start_date !!}";
                            var timestring2 = "{!! date('m/d/Y') !!}";
                            $('#datetimepicker3').datetimepicker({
                                format: 'DD/MM/YYYY',
                                minDate: moment(timestring1).startOf('day'),
                                maxDate: moment(timestring2).startOf('day'),
                                widgetParent: '#end_date',
                                widgetPositioning: { horizontal: 'left', vertical: 'bottom' }
                            });
                        });
                    </script>

                    <div class='col-sm-2'>
                        <label for="report_priority" class="form-label mb-1">Priority</label>
                        <?php $reportPriorities = App\Model\helpdesk\Ticket\Ticket_Priority::orderBy('priority_id')->get(['priority_id', 'priority', 'priority_desc']); ?>
                        <select name="priority_id" id="report_priority" class="form-select form-select-sm">
                            <option value="all">All Priorities</option>
                            @foreach($reportPriorities as $prio)
                            <option value="{{ $prio->priority_id }}">{{ ucfirst($prio->priority_desc ?: $prio->priority) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class='col-sm-2'>
                        <label for="report_status" class="form-label mb-1">Ticket Status</label>
                        <select name="status_filter" id="report_status" class="form-select form-select-sm">
                            <option value="all">All Statuses</option>
                            <option value="open">Open</option>
                            <option value="in_progress">IN Progress</option>
                            <option value="overdue">Overdue</option>
                            <option value="due_today">Due Today</option>
                            <option value="unassigned">Unassigned</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>

                    <div class='col-sm-2 d-flex gap-1 align-items-end'>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                {!! Lang::get('lang.select') !!}
                            </button>
                            <div class="dropdown-menu" role="menu">
                                <a href="#" id="stop" class="dropdown-item">
                                    <input type="checkbox" name="open" id="open"> {!! lang::get('lang.created') !!} {!! lang::get('lang.tickets') !!}
                                </a>

                                <a href="#" id="stop" class="dropdown-item">
                                    <input type="checkbox" name="closed" id="closed"> {!! lang::get('lang.closed') !!} {!! lang::get('lang.tickets') !!}
                                </a>

                                <a href="#" id="stop" class="dropdown-item">
                                    <input type="checkbox" name="reopened" id="reopened"> {!! lang::get('lang.reopened') !!} {!! lang::get('lang.tickets') !!}
                                </a>
                            </div>
                        </div>
                        <input type="submit" class="btn btn-primary btn-sm" value="{{trans('lang.submit')}}" id="submit">
                        <a class="btn btn-success btn-sm text-nowrap" href="#" id="pdf"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                    </div>
                </div>
                <div class="d-flex justify-content-end mb-2">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-secondary" id="click_day">{{trans('lang.day')}}</button>
                        <button type="button" class="btn btn-secondary" id="click_week">{{trans('lang.week')}}</button>
                        <button type="button" class="btn btn-secondary" id="click_month">{{trans('lang.month')}}</button>
                    </div>
                </div>

                <div class="row">
                    <style>
                        #legend-holder { float: left; width: 32px; height: 16px;}
                    </style>
                    <div class="col-md-2"><span id="legend-holder" style="background-color: #6C96DF;"></span>&nbsp; <span> <span id="total-created-tickets1" ></span> {!! Lang::get('lang.tickets') !!} {!! Lang::get('lang.created') !!}</span></div> 
                    <div class="col-md-2"><span id="legend-holder" style="background-color: #6DC5B2;"></span>&nbsp; <span> <span id="total-reopen-tickets1"></span> {!! Lang::get('lang.tickets') !!} {!! Lang::get('lang.reopen') !!}</span></div> 
                    <div class="col-md-2"><span id="legend-holder" style="background-color: #E3B870;"></span>&nbsp; <span> <span id="total-closed-tickets1"></span> {!! Lang::get('lang.tickets') !!} {!! Lang::get('lang.closed') !!}</span></div> 
                </div>
            </div>
        </form>
        <div class="chart">
            <canvas class="chart-data" id="tickets-graph" width="1000" height="250"></canvas>   
        </div>
    </div>

    <div class="card-footer">
        <div class="row text-center g-2">
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-primary" id="kpi-open">0</div>
                    <div class="small text-muted">Open</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-info" id="kpi-in-progress">0</div>
                    <div class="small text-muted">IN Progress</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-danger" id="kpi-overdue">0</div>
                    <div class="small text-muted">Overdue</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-warning" id="kpi-due-today">0</div>
                    <div class="small text-muted">Due Today</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-purple" style="color:#7c3aed;" id="kpi-unassigned">0</div>
                    <div class="small text-muted">Unassigned</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-dark" id="kpi-created">0</div>
                    <div class="small text-muted">{!! Lang::get('lang.Total_Created') !!}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-secondary" id="kpi-reopened">0</div>
                    <div class="small text-muted">{!! Lang::get('lang.Total_Reopened') !!}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="border rounded p-2 bg-white">
                    <div class="fs-4 fw-bold text-success" id="kpi-closed">0</div>
                    <div class="small text-muted">{!! Lang::get('lang.Total_Closed') !!}</div>
                </div>
            </div>
        </div>
        <div class="d-none">
            <span id="total-inprogress-tickets"></span>
            <span id="total-created-tickets"></span>
            <span id="total-reopen-tickets"></span>
            <span id="total-closed-tickets"></span>
        </div>
    </div>
</div><!-- /.box -->

<style>
    .dept-user-table, #user-wise-table { font-size: 1rem; }
    .dept-user-table thead th, #user-wise-table thead th { font-size: 1rem; font-weight: 700; padding: 12px 10px; }
    .dept-user-table tbody td, #user-wise-table tbody td { font-size: 1rem; padding: 11px 10px; }
    .dept-user-table .badge, #user-wise-table .badge { font-size: 0.95rem; padding: 0.42em 0.75em; min-width: 28px; }
    .dept-kpi-strip { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; margin-bottom: 14px; }
    .dept-kpi-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 6px; text-align: center; }
    .dept-kpi-val { font-size: 1.35rem; font-weight: 700; line-height: 1.1; }
    .dept-kpi-lbl { font-size: 0.78rem; color: #64748b; text-transform: uppercase; font-weight: 700; margin-top: 3px; }
    @media (max-width: 767px) { .dept-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
<div class="row g-3 mb-3" id="report-bar-charts">
    <div class="col-12">
        <div class="card card-light">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0" style="font-size:1.05rem;"><i class="fa-solid fa-flag"></i> Priority-Wise Breakdown</h3>
                <small class="text-muted">Open / IN Progress / Overdue / Due Today / Closed</small>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 mb-2 small">
                    <span><span class="badge bg-primary">&nbsp;</span> Open</span>
                    <span><span class="badge bg-info text-dark">&nbsp;</span> IN Progress</span>
                    <span><span class="badge bg-danger">&nbsp;</span> Overdue</span>
                    <span><span class="badge bg-warning text-dark">&nbsp;</span> Due Today</span>
                    <span><span class="badge bg-success">&nbsp;</span> Closed</span>
                </div>
                <div id="priority-bar-wrap" style="width:100%;">
                    <canvas id="priority-bar-chart" height="320" style="width:100%;height:320px;"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card card-light">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title mb-0" style="font-size:1.05rem;"><i class="fa-solid fa-users-viewfinder"></i> Workload Allocation Bar Chart</h3>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-primary active" id="btn-workload-user">User-Wise</button>
                    <button type="button" class="btn btn-outline-primary" id="btn-workload-dept">Department-Wise</button>
                </div>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 mb-2 small">
                    <span><span class="badge bg-primary">&nbsp;</span> Open</span>
                    <span><span class="badge bg-info text-dark">&nbsp;</span> IN Progress</span>
                    <span><span class="badge bg-danger">&nbsp;</span> Overdue</span>
                    <span><span class="badge bg-warning text-dark">&nbsp;</span> Due Today</span>
                    <span><span class="badge bg-success">&nbsp;</span> Closed</span>
                </div>
                <div id="workload-bar-wrap" style="width:100%;">
                    <canvas id="workload-bar-chart" height="320" style="width:100%;height:320px;"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="card card-light mb-3" id="priority-table-card">
    <div class="card-header">
        <h3 class="card-title mb-0" style="font-size:1.1rem;"><i class="fa-solid fa-flag"></i> Priority-Wise Ticket Breakdown</h3>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 dept-user-table">
            <thead>
                <tr>
                    <th>Priority</th>
                    <th class="text-center">Open</th>
                    <th class="text-center">IN Progress</th>
                    <th class="text-center">Overdue</th>
                    <th class="text-center">Due Today</th>
                    <th class="text-center">Unassigned</th>
                    <th class="text-center">Closed</th>
                    <th class="text-center">Total</th>
                </tr>
            </thead>
            <tbody id="priority-table-body">
                <tr><td colspan="8" class="text-center text-muted py-2">Loading priority breakdown...</td></tr>
            </tbody>
        </table>
    </div>
</div>
<div id="department-sections-container" class="mb-3">
    <div class="card card-light mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0" style="font-size: 1.15rem;"><i class="fa-solid fa-users"></i> Department &amp; User-Wise Ticket Report</h3>
            <span class="text-muted" id="summary-filter-label" style="font-size: 0.95rem;"></span>
        </div>
        <div class="card-body text-center text-muted py-3">Loading department &amp; user-wise report...</div>
    </div>
</div>

<div class="card card-light">
    <div class="card-header">
        <h3 class="card-title">{!! Lang::get('lang.tabular') !!}</h3>
    </div>
    <div class="card-body">
        <table class="table table-bordered" id="tabular">
        </table>
    </div>
</div>

<form action="{!! route('help.topic.pdf') !!}" method="POST" id="form_pdf" data-submit-guard-timeout="4000">
    <input type="hidden" name="pdf_form" value="" id="pdf_form">
    <input type="hidden" name="pdf_form_help_topic" value="" id="pdf_form_help_topic">
    <input type="hidden" name="department_id" value="all" id="pdf_department_id">
    <input type="hidden" name="help_topic_id" value="all" id="pdf_help_topic_id">
    <input type="hidden" name="user_id" value="all" id="pdf_user_id">
    <input type="hidden" name="priority_id" value="all" id="pdf_priority_id">
    <input type="hidden" name="status_filter" value="all" id="pdf_status_filter">
    <input type="hidden" name="start_date" value="" id="pdf_start_date">
    <input type="hidden" name="end_date" value="" id="pdf_end_date">
    <input type="hidden" name="_token" value="{{ csrf_token() }}" />
    <input type="submit" style="display:none;">
</form>

<div id="refresh"> 
    <script src="{{asset("lb-faveo/plugins/chartjs/Chart.min.js")}}" type="text/javascript"></script>
</div>
<script type="text/javascript">
    var result1a;
//    var help_topic_global;
                        $(document).ready(function() {
                            $.getJSON("help-topic-report", function(result) {
                                var labels = [], open = [], closed = [], reopened = [], openStatus = [], inProg = [], overdueArr = [], unassignedArr = [], open_total = 0, closed_total = 0, reopened_total = 0;
                                //,data2=[],data3=[],data4=[];+
                                var tableRef = document.getElementById('tabular');
                                while (tableRef.rows.length > 0)
                                {
                                    tableRef.deleteRow(0);
                                }
                                var header = tableRef.createTHead();
                                var row = header.insertRow(0);
                                var body = tableRef.createTBody();
                                window.result1a = result;
//                                window.help_topic_global = document.getElementById('help_topic');
                                for (var i = 0; i < result.length; i++) {
                                    var row1 = body.insertRow(0);
//                                    if(i % 4 === 0) {
                                    labels.push(result[i].date);
//                                    } else {
//                                        labels.push("");
//                                    }

                                    open.push(result[i].open);
                                    if (i == 1) {
                                        var cell = row.insertCell(0);
                                        cell.innerHTML = "<b>{!! Lang::get('lang.reopened') !!}</b>";
                                        var cell = row.insertCell(0);
                                        cell.innerHTML = "<b>{!! Lang::get('lang.closed') !!}</b>";
                                        var cell = row.insertCell(0);
                                        cell.innerHTML = "<b>{!! Lang::get('lang.created') !!}</b>";
                                        var cell = row.insertCell(0);
                                        cell.innerHTML = "<b>{!! Lang::get('lang.date') !!}</b>";
                                    }
                                    var cell1 = row1.insertCell(0);
                                    cell1.innerHTML = "<b>" + result[i].reopened + "</b>";
                                    var cell1 = row1.insertCell(0);
                                    cell1.innerHTML = "<b>" + result[i].closed + "</b>";
                                    var cell1 = row1.insertCell(0);
                                    cell1.innerHTML = "<b>" + result[i].open + "</b>";
                                    var cell1 = row1.insertCell(0);
                                    cell1.innerHTML = "<b>" + result[i].date + "</b>";

                                    closed.push(result[i].closed);
                                    reopened.push(result[i].reopened);
                                    openStatus.push(result[i].open_status || 0);
                                    inProg.push(result[i].in_progress_daily || 0);
                                    overdueArr.push(result[i].overdue_daily || 0);
                                    unassignedArr.push(result[i].unassigned_daily || 0);
                                    // data4.push(result[i].open);
                                    open_total += parseInt(result[i].open);
                                    closed_total += parseInt(result[i].closed);
                                    reopened_total += parseInt(result[i].reopened);
                                    
                                    $inprog = result[i].inprogress;
                                }
                                var buyerData = {
                                    labels: labels,
                                    datasets: [
                                        {
                                            label: "Created",
                                            fillColor: "rgba(93, 189, 255, 0.05)",
                                            strokeColor: "rgba(2, 69, 195, 0.9)",
                                            pointColor: "rgba(2, 69, 195, 0.9)",
                                            pointStrokeColor: "#c1c7d1",
                                            pointHighlightFill: "#fff",
                                            pointHighlightStroke: "rgba(220,220,220,1)",
                                            data: open
                                        }, {
                                            label: "Open",
                                            fillColor: "rgba(13, 110, 253, 0.04)",
                                            strokeColor: "#0d6efd",
                                            pointColor: "#0d6efd",
                                            pointStrokeColor: "#fff",
                                            data: openStatus
                                        }, {
                                            label: "IN Progress",
                                            fillColor: "rgba(13, 202, 240, 0.04)",
                                            strokeColor: "#0dcaf0",
                                            pointColor: "#0dcaf0",
                                            pointStrokeColor: "#fff",
                                            data: inProg
                                        }, {
                                            label: "Overdue",
                                            fillColor: "rgba(220, 53, 69, 0.04)",
                                            strokeColor: "#dc3545",
                                            pointColor: "#dc3545",
                                            pointStrokeColor: "#fff",
                                            data: overdueArr
                                        }, {
                                            label: "Unassigned",
                                            fillColor: "rgba(124, 58, 237, 0.04)",
                                            strokeColor: "#7c3aed",
                                            pointColor: "#7c3aed",
                                            pointStrokeColor: "#fff",
                                            data: unassignedArr
                                        }, {
                                            label: "Closed",
                                            fillColor: "rgba(255, 206, 96, 0.08)",
                                            strokeColor: "rgba(221, 129, 0, 0.94)",
                                            pointColor: "rgba(221, 129, 0, 0.94)",
                                            pointStrokeColor: "rgba(60,141,188,1)",
                                            pointHighlightFill: "#fff",
                                            pointHighlightStroke: "rgba(60,141,188,1)",
                                            data: closed
                                        }, {
                                            label: "Reopened",
                                            fillColor: "rgba(104, 255, 220, 0.06)",
                                            strokeColor: "rgba(0, 149, 115, 0.94)",
                                            pointColor: "rgba(0, 149, 115, 0.94)",
                                            pointStrokeColor: "rgba(60,141,188,1)",
                                            pointHighlightFill: "#fff",
                                            pointHighlightStroke: "rgba(60,141,188,1)",
                                            data: reopened
                                        }
                                    ]
                                };
                                $("#total-created-tickets").html(open_total);
                                $("#total-reopen-tickets").html(reopened_total);
                                $("#total-closed-tickets").html(closed_total);
                                $("#total-inprogress-tickets").html($inprog);
                                var myLineChart = new Chart(document.getElementById("tickets-graph").getContext("2d")).Line(buyerData, {
                                    showScale: true,
                                    //Boolean - Whether grid lines are shown across the chart
                                    scaleShowGridLines: true,
                                    //String - Colour of the grid lines
                                    scaleGridLineColor: "rgba(0,0,0,.05)",
                                    //Number - Width of the grid lines
                                    scaleGridLineWidth: 1,
                                    //Boolean - Whether to show horizontal lines (except X axis)
                                    scaleShowHorizontalLines: true,
                                    //Boolean - Whether to show vertical lines (except Y axis)
                                    scaleShowVerticalLines: true,
                                    //Boolean - Whether the line is curved between points
                                    bezierCurve: true,
                                    //Number - Tension of the bezier curve between points
                                    bezierCurveTension: 0.3,
                                    //Boolean - Whether to show a dot for each point
                                    pointDot: true,
                                    //Number - Radius of each point dot in pixels
                                    pointDotRadius: 1,
                                    //Number - Pixel width of point dot stroke
                                    pointDotStrokeWidth: 1,
                                    //Number - amount extra to add to the radius to cater for hit detection outside the drawn point
                                    pointHitDetectionRadius: 10,
                                    //Boolean - Whether to show a stroke for datasets
                                    datasetStroke: true,
                                    //Number - Pixel width of dataset stroke
                                    datasetStrokeWidth: 1,
                                    //Boolean - Whether to fill the dataset with a color
                                    datasetFill: true,
                                    //String - A legend template
                                    //Boolean - whether to maintain the starting aspect ratio or not when responsive, if set to false, will take up entire container
                                    maintainAspectRatio: true,
                                    //Boolean - whether to make the chart responsive to window resizing
                                    responsive: true

                                });
//                                document.getElementById("legendDiv").innerHTML = myLineChart.generateLegend();
                            });
                            $('#click_day').click(function() {
                                $('#click_week').removeClass('btn-primary');
                                $('#click_week').addClass('btn-secondary');
                                $('#click_month').removeClass('btn-primary');
                                $('#click_month').addClass('btn-secondary');
                                $('#click_day').removeClass('btn-secondary');
                                $('#click_day').addClass('btn-primary');
                                $("#duration").val("day");
                                document.getElementById("open").checked = false;
                                document.getElementById("closed").checked = false;
                                document.getElementById("reopened").checked = false;
                                $('#foo').submit();
                            });
                            $('#click_week').click(function() {
                                $('#click_day').removeClass('btn-primary');
                                $('#click_day').addClass('btn-secondary');
                                $('#click_month').removeClass('btn-primary');
                                $('#click_month').addClass('btn-secondary');
                                $('#click_week').removeClass('btn-secondary');
                                $('#click_week').addClass('btn-primary');
                                $("#duration").val("week");
                                document.getElementById("open").checked = false;
                                document.getElementById("closed").checked = false;
                                document.getElementById("reopened").checked = false;
                                $('#foo').submit();
                            });
                            $('#click_month').click(function() {
                                $('#click_week').removeClass('btn-primary');
                                $('#click_week').addClass('btn-secondary');
                                $('#click_day').removeClass('btn-primary');
                                $('#click_day').addClass('btn-secondary');
                                $('#click_month').removeClass('btn-secondary');
                                $('#click_month').addClass('btn-primary');
                                $("#duration").val("month");
                                document.getElementById("open").checked = false;
                                document.getElementById("closed").checked = false;
                                document.getElementById("reopened").checked = false;
                                $('#foo').submit();
                            });
                            $('#submit').click(function() {
                                $('#click_week').removeClass('btn-primary');
                                $('#click_week').addClass('btn-secondary');
                                $('#click_day').removeClass('btn-primary');
                                $('#click_day').addClass('btn-secondary');
                                $('#click_month').removeClass('btn-primary');
                                $('#click_month').addClass('btn-secondary');
                                $("#duration").val('');
                            });

                            $('#foo').submit(function(event) {
                                // get the form data
                                // there are many ways to get this data using jQuery (you can use the class or id also)
                                var date1 = $('#datepicker4').val();
                                var date2 = $('#datetimepicker3').val();
                                var help_topic = $('#help_topic').val();
                                var duration = $('#duration').val();
                                if (!duration) {
                                    if (!date1) {
                                        $('#start_date').addClass("has-error");
                                    } else {
                                        $('#start_date').removeClass("has-error");
                                    }
                                    if (!date2) {
                                        $('#end_date').addClass("has-error");
                                    } else {
                                        $('#end_date').removeClass("has-error");
                                    }
                                    if (!date1 || !date2) {
                                        return false;
                                    }

                                    var formData = date1.split("/").join('-');
                                    var dateData = date2.split("/").join('-');
                                } else {
                                    var formData = null;
                                    var dateData = null;
                                    $('#datepicker4').val('');
                                    $('#datetimepicker3').val('');
                                }
                                var data = $('#foo').serialize();
                                // process the form
                                $.ajax({
                                    type: 'POST', // define the type of HTTP verb we want to use (POST for our form)
                                    url: 'help-topic-report/' + dateData + '/' + formData + '/' + help_topic, // the url where we want to POST
                                    dataType: 'json', // what type of data do we expect back from the server
                                    data: data, // our data object

                                    success: function(result2) {
                                        window.result1a = result2;
                                        var tableRef = document.getElementById('tabular');
                                        while (tableRef.rows.length > 0)
                                        {
                                            tableRef.deleteRow(0);
                                        }

                                        var labels = [], open = [], closed = [], reopened = [], openStatus = [], inProg = [], overdueArr = [], unassignedArr = [], open_total = 0, closed_total = 0, reopened_total = 0;
                                        var header = tableRef.createTHead();
                                        var row = header.insertRow(0);
                                        var body = tableRef.createTBody();

                                        for (var i = 0; i < result2.length; i++) {
                                            labels.push(result2[i].date);
                                            var date123 = result2[i].date;

                                            var row1 = body.insertRow(0);

                                            if (result2[i].reopened) {
                                                reopened.push(result2[i].reopened);
                                                reopened_total += parseInt(result2[i].reopened);
                                                if (i == 1) {
                                                    var cell = row.insertCell(0);
                                                    cell.innerHTML = "<b>{!! Lang::get('lang.reopened') !!}</b>";
                                                }
                                                var cell1 = row1.insertCell(0);
                                                cell1.innerHTML = "<b>" + result2[i].reopened + "</b>";
                                            } else {
                                                reopened.push("");
                                                reopened_total += 0;
                                            }

                                            if (result2[i].closed) {
                                                closed.push(result2[i].closed);
                                                closed_total += parseInt(result2[i].closed);
                                                if (i == 1) {
                                                    var cell = row.insertCell(0);
                                                    cell.innerHTML = "<b>{!! Lang::get('lang.closed') !!}</b>";
                                                }
                                                var cell1 = row1.insertCell(0);
                                                cell1.innerHTML = "<b>" + result2[i].closed + "</b>";
                                            } else {
                                                closed.push("");
                                                closed_total += 0;
                                            }

                                            if (result2[i].open) {
                                                open.push(result2[i].open);
                                                open_total += parseInt(result2[i].open);
                                                if (i == 1) {
                                                    var cell = row.insertCell(0);
                                                    cell.innerHTML = "<b>{!! Lang::get('lang.created') !!}</b>";
                                                }
                                                var cell1 = row1.insertCell(0);
                                                cell1.innerHTML = "<b>" + result2[i].open + "</b>";
                                            } else {
                                                open.push("");
                                                open_total += 0;
                                            }

                                            if (i == 1) {
                                                var cell = row.insertCell(0);
                                                cell.innerHTML = "<b>{!! Lang::get('lang.date') !!}</b>";
                                            }

                                            var cell1 = row1.insertCell(0);
                                            cell1.innerHTML = "<b>" + result2[i].date + "</b>";
                                            $inprog = result2[i].inprogress;
                                        }
                                        $("#head123").html("</tr>");

                                        var buyerData = {
                                            labels: labels,
                                            datasets: [
                                                {
                                                    label: "Open Tickets",
                                                    fillColor: "rgba(93, 189, 255, 0.05)",
                                                    strokeColor: "rgba(2, 69, 195, 0.9)",
                                                    pointColor: "rgba(2, 69, 195, 0.9)",
                                                    pointStrokeColor: "#c1c7d1",
                                                    pointHighlightFill: "#fff",
                                                    pointHighlightStroke: "rgba(220,220,220,1)",
                                                    data: open
                                                }
                                                , {
                                                    label: "Closed Tickets",
                                                    fillColor: "rgba(255, 206, 96, 0.08)",
                                                    strokeColor: "rgba(221, 129, 0, 0.94)",
                                                    pointColor: "rgba(221, 129, 0, 0.94)",
                                                    pointStrokeColor: "rgba(60,141,188,1)",
                                                    pointHighlightFill: "#fff",
                                                    pointHighlightStroke: "rgba(60,141,188,1)",
                                                    data: closed
                                                }
                                                , {
                                                    label: "Reopened Tickets",
                                                    fillColor: "rgba(104, 255, 220, 0.06)",
                                                    strokeColor: "rgba(0, 149, 115, 0.94)",
                                                    pointColor: "rgba(0, 149, 115, 0.94)",
                                                    pointStrokeColor: "rgba(60,141,188,1)",
                                                    pointHighlightFill: "#fff",
                                                    pointHighlightStroke: "rgba(60,141,188,1)",
                                                    data: reopened
                                                }
                                            ]
                                        };
                                        $("#total-created-tickets").html(open_total);
                                        $("#total-reopen-tickets").html(reopened_total);
                                        $("#total-closed-tickets").html(closed_total);
                                        $("#total-inprogress-tickets").html($inprog);
                                        
                                        var myLineChart = new Chart(document.getElementById("tickets-graph").getContext("2d")).Line(buyerData, {
                                            showScale: true,
                                            //Boolean - Whether grid lines are shown across the chart
                                            scaleShowGridLines: true,
                                            //String - Colour of the grid lines
                                            scaleGridLineColor: "rgba(0,0,0,.05)",
                                            //Number - Width of the grid lines
                                            scaleGridLineWidth: 1,
                                            //Boolean - Whether to show horizontal lines (except X axis)
                                            scaleShowHorizontalLines: false,
                                            //Boolean - Whether to show vertical lines (except Y axis)
                                            scaleShowVerticalLines: false,
                                            //Boolean - Whether the line is curved between points
                                            bezierCurve: true,
                                            //Number - Tension of the bezier curve between points
                                            bezierCurveTension: 0.3,
                                            //Boolean - Whether to show a dot for each point
                                            pointDot: true,
                                            //Number - Radius of each point dot in pixels
                                            pointDotRadius: 1,
                                            //Number - Pixel width of point dot stroke
                                            pointDotStrokeWidth: 1,
                                            //Number - amount extra to add to the radius to cater for hit detection outside the drawn point
                                            pointHitDetectionRadius: 10,
                                            //Boolean - Whether to show a stroke for datasets
                                            datasetStroke: true,
                                            //Number - Pixel width of dataset stroke
                                            datasetStrokeWidth: 1,
                                            //Boolean - Whether to fill the dataset with a color
                                            datasetFill: true,
                                            //String - A legend template
                                            //Boolean - whether to maintain the starting aspect ratio or not when responsive, if set to false, will take up entire container
                                            maintainAspectRatio: true,
                                            //Boolean - whether to make the chart responsive to window resizing
                                            responsive: true

                                        });
                                        myLineChart.options.responsive = false;
                                        $("#tickets-graph").remove();
                                        $(".chart").html("<canvas id='tickets-graph' width='1000' height='250'></canvas>");
                                        var myLineChart1 = new Chart(document.getElementById("tickets-graph").getContext("2d")).Line(buyerData, {
                                            showScale: true,
                                            //Boolean - Whether grid lines are shown across the chart
                                            scaleShowGridLines: true,
                                            //String - Colour of the grid lines
                                            scaleGridLineColor: "rgba(0,0,0,.05)",
                                            //Number - Width of the grid lines
                                            scaleGridLineWidth: 1,
                                            //Boolean - Whether to show horizontal lines (except X axis)
                                            scaleShowHorizontalLines: true,
                                            //Boolean - Whether to show vertical lines (except Y axis)
                                            scaleShowVerticalLines: false,
                                            //Boolean - Whether the line is curved between points
                                            bezierCurve: true,
                                            //Number - Tension of the bezier curve between points
                                            bezierCurveTension: 0.3,
                                            //Boolean - Whether to show a dot for each point
                                            pointDot: true,
                                            //Number - Radius of each point dot in pixels
                                            pointDotRadius: 1,
                                            //Number - Pixel width of point dot stroke
                                            pointDotStrokeWidth: 1,
                                            //Number - amount extra to add to the radius to cater for hit detection outside the drawn point
                                            pointHitDetectionRadius: 10,
                                            //Boolean - Whether to show a stroke for datasets
                                            datasetStroke: true,
                                            //Number - Pixel width of dataset stroke
                                            datasetStrokeWidth: 1,
                                            //Boolean - Whether to fill the dataset with a color
                                            datasetFill: true,
                                            //String - A legend template
                                            //Boolean - whether to maintain the starting aspect ratio or not when responsive, if set to false, will take up entire container
                                            maintainAspectRatio: true,
                                            //Boolean - whether to make the chart responsive to window resizing
                                            responsive: true
                                        });
//                                        document.getElementById("legendDiv").innerHTML = myLineChart1.generateLegend();
                                    }
                                });
                                // using the done promise callback
                                // stop the form from submitting the normal way and refreshing the page
                                event.preventDefault();
                            });
                            var lastSummaryData = null;
                            var workloadChartMode = 'user';

                            function renderReportBarCharts(res) {
                                if (!res || typeof Chart === 'undefined') return;
                                lastSummaryData = res;
                                var c = res.counts || {};
                                var commonBarOpts = {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    scaleBeginAtZero: true,
                                    scaleFontSize: 12,
                                    barValueSpacing: 6,
                                    barDatasetSpacing: 2,
                                    tooltipTemplate: "<%if (label){%><%=label%>: <%}%><%= value %>",
                                    multiTooltipTemplate: "<%= datasetLabel %>: <%= value %>"
                                };

                                var prios = res.priority_rows || [];
                                var selectedPrio = $('#report_priority').val() || 'all';
                                if (selectedPrio !== 'all') {
                                    prios = prios.filter(function (p) { return String(p.id) === String(selectedPrio); });
                                }
                                if (prios.length > 0) {
                                    var prioW = Math.max(($('#priority-bar-wrap').width() || 900), 480);
                                    $('#priority-bar-wrap').html('<canvas id="priority-bar-chart" width="' + prioW + '" height="320" style="width:100%;height:320px;"></canvas>');
                                    var prioCtx = document.getElementById('priority-bar-chart').getContext('2d');
                                    new Chart(prioCtx).Bar({
                                        labels: prios.map(function (p) { return p.name; }),
                                        datasets: [
                                            { label: 'Open', fillColor: 'rgba(13,110,253,0.85)', strokeColor: '#0d6efd', data: prios.map(function (p) { return p.open || 0; }) },
                                            { label: 'IN Progress', fillColor: 'rgba(13,202,240,0.85)', strokeColor: '#0dcaf0', data: prios.map(function (p) { return p.in_progress || 0; }) },
                                            { label: 'Overdue', fillColor: 'rgba(220,53,69,0.88)', strokeColor: '#dc3545', data: prios.map(function (p) { return p.overdue || 0; }) },
                                            { label: 'Due Today', fillColor: 'rgba(255,193,7,0.88)', strokeColor: '#ffc107', data: prios.map(function (p) { return p.due_today || 0; }) },
                                            { label: 'Closed', fillColor: 'rgba(25,135,84,0.85)', strokeColor: '#198754', data: prios.map(function (p) { return p.closed || 0; }) }
                                        ]
                                    }, commonBarOpts);
                                }

                                var rows = [];
                                if (workloadChartMode === 'dept') {
                                    rows = (res.department_sections || []).map(function (s) {
                                        var sc = s.counts || {};
                                        return { name: s.department_name, open: sc.open || 0, in_progress: sc.in_progress || 0, overdue: sc.overdue || 0, due_today: sc.due_today || 0, closed: sc.closed || 0 };
                                    });
                                } else {
                                    (res.department_sections || []).forEach(function (s) {
                                        (s.user_rows || []).forEach(function (u) { rows.push(u); });
                                    });
                                }
                                if (rows.length > 0) {
                                    var wWidth = Math.max(($('#workload-bar-wrap').width() || 1000), rows.length * 100);
                                    $('#workload-bar-wrap').html('<canvas id="workload-bar-chart" width="' + wWidth + '" height="320" style="width:100%;height:320px;"></canvas>');
                                    var wCtx = document.getElementById('workload-bar-chart').getContext('2d');
                                    new Chart(wCtx).Bar({
                                        labels: rows.map(function (r) { return r.name; }),
                                        datasets: [
                                            { label: 'Open', fillColor: 'rgba(13,110,253,0.85)', strokeColor: '#0d6efd', data: rows.map(function (r) { return r.open || 0; }) },
                                            { label: 'IN Progress', fillColor: 'rgba(13,202,240,0.85)', strokeColor: '#0dcaf0', data: rows.map(function (r) { return r.in_progress || 0; }) },
                                            { label: 'Overdue', fillColor: 'rgba(220,53,69,0.88)', strokeColor: '#dc3545', data: rows.map(function (r) { return r.overdue || 0; }) },
                                            { label: 'Due Today', fillColor: 'rgba(255,193,7,0.88)', strokeColor: '#ffc107', data: rows.map(function (r) { return r.due_today || 0; }) },
                                            { label: 'Closed', fillColor: 'rgba(25,135,84,0.85)', strokeColor: '#198754', data: rows.map(function (r) { return r.closed || 0; }) }
                                        ]
                                    }, commonBarOpts);
                                }
                            }
                            $(window).on('resize', function () {
                                if (lastSummaryData) {
                                    renderReportBarCharts(lastSummaryData);
                                }
                            });

                            $('#btn-workload-user').on('click', function () {
                                workloadChartMode = 'user';
                                $(this).addClass('btn-primary active').removeClass('btn-outline-primary');
                                $('#btn-workload-dept').addClass('btn-outline-primary').removeClass('btn-primary active');
                                renderReportBarCharts(lastSummaryData);
                            });
                            $('#btn-workload-dept').on('click', function () {
                                workloadChartMode = 'dept';
                                $(this).addClass('btn-primary active').removeClass('btn-outline-primary');
                                $('#btn-workload-user').addClass('btn-outline-primary').removeClass('btn-primary active');
                                renderReportBarCharts(lastSummaryData);
                            });

                            function refreshReportSummary() {
                                var deptId = $('#report_department').val() || 'all';
                                var topicId = $('#help_topic').val() || 'all';
                                var userId = $('#report_user').val() || 'all';
                                var priorityId = $('#report_priority').val() || 'all';
                                var statusFilter = $('#report_status').val() || 'all';
                                var startDate = $('#datepicker4').val() || '';
                                var endDate = $('#datetimepicker3').val() || '';

                                $.getJSON("{{ route('report.summary') }}", {
                                    department_id: deptId,
                                    help_topic_id: topicId,
                                    user_id: userId,
                                    priority_id: priorityId,
                                    status_filter: statusFilter,
                                    start_date: startDate,
                                    end_date: endDate
                                }, function (res) {
                                    if (!res || !res.counts) return;
                                    $('#kpi-open').text(res.counts.open);
                                    $('#kpi-in-progress').text(res.counts.in_progress);
                                    $('#kpi-overdue').text(res.counts.overdue);
                                    $('#kpi-due-today').text(res.counts.due_today);
                                    $('#kpi-unassigned').text(res.counts.unassigned || 0);
                                    $('#kpi-created').text(res.counts.created);
                                    $('#kpi-reopened').text(res.counts.reopened);
                                    $('#kpi-closed').text(res.counts.closed);
                                    renderReportBarCharts(res);

                                    if (res.filters) {
                                        $('#summary-filter-label').text(
                                            res.filters.department + ' | ' + res.filters.user + ' | ' + res.filters.start_date + ' - ' + res.filters.end_date
                                        );
                                    }

                                    var $pBody = $('#priority-table-body');
                                    $pBody.empty();
                                    var pRows = res.priority_rows || [];
                                    if (pRows.length === 0) {
                                        $pBody.append('<tr><td colspan="8" class="text-center text-muted py-2">No priorities found.</td></tr>');
                                    } else {
                                        pRows.forEach(function (pr) {
                                            $pBody.append(
                                                '<tr>' +
                                                    '<td class="fw-semibold"><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:' + (pr.color || '#64748b') + ';margin-right:6px;"></span>' + $('<div>').text(pr.name).html() + '</td>' +
                                                    '<td class="text-center"><span class="badge bg-primary">' + (pr.open || 0) + '</span></td>' +
                                                    '<td class="text-center"><span class="badge bg-info text-dark">' + (pr.in_progress || 0) + '</span></td>' +
                                                    '<td class="text-center"><span class="badge bg-danger">' + (pr.overdue || 0) + '</span></td>' +
                                                    '<td class="text-center"><span class="badge bg-warning text-dark">' + (pr.due_today || 0) + '</span></td>' +
                                                    '<td class="text-center"><span class="badge bg-secondary">' + (pr.unassigned || 0) + '</span></td>' +
                                                    '<td class="text-center"><span class="badge bg-success">' + (pr.closed || 0) + '</span></td>' +
                                                    '<td class="text-center fw-bold">' + (pr.total || 0) + '</td>' +
                                                '</tr>'
                                            );
                                        });
                                    }

                                    var $container = $('#department-sections-container');
                                    $container.empty();
                                    var sections = (res.department_sections && res.department_sections.length) ? res.department_sections : [];
                                    if (sections.length === 0) {
                                        $container.append('<div class="card card-light mb-3"><div class="card-body text-center text-muted py-3">No matching departments or agents found.</div></div>');
                                        return;
                                    }
                                    var filterTxt = res.filters ? (res.filters.department + ' | ' + res.filters.user + ' | ' + res.filters.start_date + ' - ' + res.filters.end_date) : '';
                                    sections.forEach(function (sec) {
                                        var dc = sec.counts || {};
                                        var kpiHtml =
                                            '<div class="dept-kpi-strip">' +
                                                '<div class="dept-kpi-box"><div class="dept-kpi-val text-primary">' + (dc.open || 0) + '</div><div class="dept-kpi-lbl">Open</div></div>' +
                                                '<div class="dept-kpi-box"><div class="dept-kpi-val text-info">' + (dc.in_progress || 0) + '</div><div class="dept-kpi-lbl">IN Progress</div></div>' +
                                                '<div class="dept-kpi-box"><div class="dept-kpi-val text-danger">' + (dc.overdue || 0) + '</div><div class="dept-kpi-lbl">Overdue</div></div>' +
                                                '<div class="dept-kpi-box"><div class="dept-kpi-val text-warning">' + (dc.due_today || 0) + '</div><div class="dept-kpi-lbl">Due Today</div></div>' +
                                                '<div class="dept-kpi-box"><div class="dept-kpi-val text-success">' + (dc.closed || 0) + '</div><div class="dept-kpi-lbl">Closed</div></div>' +
                                                '<div class="dept-kpi-box"><div class="dept-kpi-val text-dark">' + (dc.total || 0) + '</div><div class="dept-kpi-lbl">Total</div></div>' +
                                            '</div>';
                                        var rowsHtml = '';
                                        if (!sec.user_rows || sec.user_rows.length === 0) {
                                            rowsHtml = '<tr><td colspan="7" class="text-center text-muted py-2">No agents in this department.</td></tr>';
                                        } else {
                                            sec.user_rows.forEach(function (r) {
                                                rowsHtml +=
                                                    '<tr>' +
                                                        '<td class="fw-semibold">' + $('<div>').text(r.name).html() + '</td>' +
                                                        '<td class="text-center"><span class="badge bg-primary">' + r.open + '</span></td>' +
                                                        '<td class="text-center"><span class="badge bg-info text-dark">' + r.in_progress + '</span></td>' +
                                                        '<td class="text-center"><span class="badge bg-danger">' + r.overdue + '</span></td>' +
                                                        '<td class="text-center"><span class="badge bg-warning text-dark">' + r.due_today + '</span></td>' +
                                                        '<td class="text-center"><span class="badge bg-success">' + r.closed + '</span></td>' +
                                                        '<td class="text-center fw-bold">' + r.total + '</td>' +
                                                    '</tr>';
                                            });
                                        }
                                        $container.append(
                                            '<div class="card card-light mb-3">' +
                                                '<div class="card-header d-flex justify-content-between align-items-center">' +
                                                    '<h3 class="card-title mb-0" style="font-size:1.15rem;"><i class="fa-solid fa-building"></i> ' + $('<div>').text(sec.department_name).html() + '</h3>' +
                                                    '<span class="text-muted" style="font-size:0.9rem;">' + $('<div>').text(filterTxt).html() + '</span>' +
                                                '</div>' +
                                                '<div class="card-body">' +
                                                    kpiHtml +
                                                    '<div class="table-responsive">' +
                                                        '<table class="table table-bordered table-hover align-middle mb-0 dept-user-table">' +
                                                            '<thead><tr><th>Agent / User</th><th class="text-center">Open</th><th class="text-center">IN Progress</th><th class="text-center">Overdue</th><th class="text-center">Due Today</th><th class="text-center">Closed</th><th class="text-center">Total</th></tr></thead>' +
                                                            '<tbody>' + rowsHtml + '</tbody>' +
                                                        '</table>' +
                                                    '</div>' +
                                                '</div>' +
                                            '</div>'
                                        );
                                    });
                                });
                            }

                            $('#report_department').on('change', function () {
                                var selectedDept = $(this).val();
                                $('#report_user option').each(function () {
                                    var val = $(this).val();
                                    var optDept = String($(this).data('dept') || '');
                                    if (val === 'all' || val === 'unassigned' || selectedDept === 'all' || optDept === String(selectedDept)) {
                                        $(this).show();
                                    } else {
                                        $(this).hide();
                                    }
                                });
                                if ($('#report_user option:selected').css('display') === 'none') {
                                    $('#report_user').val('all');
                                }
                                refreshReportSummary();
                            });

                            $('#report_user, #help_topic, #report_priority, #report_status').on('change', refreshReportSummary);
                            $('#foo').on('submit', function () {
                                refreshReportSummary();
                            });
                            refreshReportSummary();

                            $("#pdf").on('click', function(e){
                                e.preventDefault();
                                document.getElementById("pdf_form").value = JSON.stringify(result1a || []);
                                document.getElementById("pdf_form_help_topic").value = $('#help_topic :selected').val() || '';
                                document.getElementById("pdf_department_id").value = $('#report_department').val() || 'all';
                                document.getElementById("pdf_help_topic_id").value = $('#help_topic').val() || 'all';
                                document.getElementById("pdf_user_id").value = $('#report_user').val() || 'all';
                                document.getElementById("pdf_priority_id").value = $('#report_priority').val() || 'all';
                                document.getElementById("pdf_status_filter").value = $('#report_status').val() || 'all';
                                document.getElementById("pdf_start_date").value = $('#datepicker4').val() || '';
                                document.getElementById("pdf_end_date").value = $('#datetimepicker3').val() || '';
                                document.getElementById("form_pdf").submit();
                            });
                        });
</script>
<script>
  $(function () {
//    $("#tabular").DataTable();
    $('#tabular').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false
    });
  });
</script>
<script type="text/javascript">
    jQuery(document).ready(function() {
        // Close a ticket
        $('#close').on('click', function(e) {
            $.ajax({
                type: "GET",
                url: "agen",
                beforeSend: function() {

                },
                success: function(response) {

                }
            })
            return false;
        });
    });
</script>
@stop