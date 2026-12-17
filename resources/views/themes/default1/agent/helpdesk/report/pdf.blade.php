<!DOCTYPE html>
<html>
<head>
    <title>Ticket Status &amp; User-Wise Report</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            margin: 18px 22px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 10px;
            margin-bottom: 14px;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
        }
        .company-logo {
            max-height: 55px;
            width: auto;
        }
        .report-title {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            text-align: right;
        }
        .report-subtitle {
            font-size: 10px;
            color: #6b7280;
            text-align: right;
            margin-top: 2px;
        }
        .meta-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 14px;
            font-size: 10px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 2px 6px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #1e293b;
            margin: 12px 0 6px 0;
            border-left: 3px solid #2563eb;
            padding-left: 6px;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .kpi-table td {
            border: 1px solid #cbd5e1;
            text-align: center;
            padding: 8px 4px;
            background: #ffffff;
            width: 14.28%;
        }
        .kpi-num {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .kpi-lbl {
            font-size: 9px;
            color: #475569;
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 10px;
        }
        .data-table th {
            background: #1e3a8a;
            color: #ffffff;
            padding: 6px 8px;
            text-align: left;
            border: 1px solid #1e3a8a;
            font-weight: bold;
        }
        .data-table th.num, .data-table td.num {
            text-align: center;
        }
        .data-table td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
        }
        .data-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .c-open { color: #2563eb; }
        .c-prog { color: #0284c7; }
        .c-over { color: #dc2626; }
        .c-due  { color: #d97706; }
        .c-cls  { color: #16a34a; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 45%;">
                @if(!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" class="company-logo" alt="Logo" />
                @else
                    <span style="font-size: 16px; font-weight: bold; color: #1e3a8a;">
                        {{ ($system && $system->name) ? $system->name : 'Helpdesk Support' }}
                    </span>
                @endif
            </td>
            <td style="width: 55%;">
                <div class="report-title">Ticket Status &amp; User-Wise Report</div>
                <div class="report-subtitle">
                    Generated: {{ $summary['filters']['generated'] ?? date('d M Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td><strong>Department:</strong> {{ $summary['filters']['department'] ?? 'All Departments' }}</td>
                <td><strong>Help Topic:</strong> {{ $summary['filters']['help_topic'] ?? 'All Help Topics' }}</td>
            </tr>
            <tr>
                <td><strong>Agent / User:</strong> {{ $summary['filters']['user'] ?? 'All Agents' }}</td>
                <td><strong>Date Range:</strong> {{ $summary['filters']['start_date'] ?? '-' }} &mdash; {{ $summary['filters']['end_date'] ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-title">Ticket Status Summary</div>
    @php $c = $summary['counts'] ?? []; @endphp
    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-num c-open">{{ $c['open'] ?? 0 }}</div>
                <div class="kpi-lbl">Open</div>
            </td>
            <td>
                <div class="kpi-num c-prog">{{ $c['in_progress'] ?? 0 }}</div>
                <div class="kpi-lbl">IN Progress</div>
            </td>
            <td>
                <div class="kpi-num c-over">{{ $c['overdue'] ?? 0 }}</div>
                <div class="kpi-lbl">Overdue</div>
            </td>
            <td>
                <div class="kpi-num c-due">{{ $c['due_today'] ?? 0 }}</div>
                <div class="kpi-lbl">Due Today</div>
            </td>
            <td>
                <div class="kpi-num">{{ $c['created'] ?? 0 }}</div>
                <div class="kpi-lbl">Created</div>
            </td>
            <td>
                <div class="kpi-num c-due">{{ $c['reopened'] ?? 0 }}</div>
                <div class="kpi-lbl">Reopened</div>
            </td>
            <td>
                <div class="kpi-num c-cls">{{ $c['closed'] ?? 0 }}</div>
                <div class="kpi-lbl">Closed</div>
            </td>
        </tr>
    </table>

    @if(!empty($summary['priority_rows']))
    <div class="section-title">Priority-Wise Ticket Breakdown</div>
    <table class="data-table" style="margin-bottom: 14px;">
        <thead>
            <tr>
                <th>Priority</th>
                <th class="num">Open</th>
                <th class="num">IN Progress</th>
                <th class="num">Overdue</th>
                <th class="num">Due Today</th>
                <th class="num">Unassigned</th>
                <th class="num">Closed</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($summary['priority_rows'] as $pr)
            <tr>
                <td>
                    <span style="display:inline-block;width:9px;height:9px;border-radius:2px;background:{{ $pr['color'] ?? '#64748b' }};margin-right:5px;"></span>
                    <strong>{{ $pr['name'] }}</strong>
                </td>
                <td class="num c-open">{{ $pr['open'] ?? 0 }}</td>
                <td class="num c-prog">{{ $pr['in_progress'] ?? 0 }}</td>
                <td class="num c-over">{{ $pr['overdue'] ?? 0 }}</td>
                <td class="num c-due">{{ $pr['due_today'] ?? 0 }}</td>
                <td class="num">{{ $pr['unassigned'] ?? 0 }}</td>
                <td class="num c-cls">{{ $pr['closed'] ?? 0 }}</td>
                <td class="num"><strong>{{ $pr['total'] ?? 0 }}</strong></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @foreach(($summary['department_sections'] ?? []) as $deptSec)
    @php $dc = $deptSec['counts'] ?? []; @endphp
    <div class="section-title">{{ $deptSec['department_name'] }} &mdash; Status &amp; User-Wise Breakdown</div>
    <table class="kpi-table">
        <tr>
            <td><div class="kpi-num c-open">{{ $dc['open'] ?? 0 }}</div><div class="kpi-lbl">Open</div></td>
            <td><div class="kpi-num c-prog">{{ $dc['in_progress'] ?? 0 }}</div><div class="kpi-lbl">IN Progress</div></td>
            <td><div class="kpi-num c-over">{{ $dc['overdue'] ?? 0 }}</div><div class="kpi-lbl">Overdue</div></td>
            <td><div class="kpi-num c-due">{{ $dc['due_today'] ?? 0 }}</div><div class="kpi-lbl">Due Today</div></td>
            <td><div class="kpi-num c-cls">{{ $dc['closed'] ?? 0 }}</div><div class="kpi-lbl">Closed</div></td>
            <td><div class="kpi-num">{{ $dc['total'] ?? 0 }}</div><div class="kpi-lbl">Total</div></td>
        </tr>
    </table>
    <table class="data-table">
        <thead>
            <tr>
                <th>Agent / User</th>
                <th class="num">Open</th>
                <th class="num">IN Progress</th>
                <th class="num">Overdue</th>
                <th class="num">Due Today</th>
                <th class="num">Closed</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse(($deptSec['user_rows'] ?? []) as $row)
            <tr>
                <td><strong>{{ $row['name'] }}</strong></td>
                <td class="num c-open"><strong>{{ $row['open'] }}</strong></td>
                <td class="num c-prog"><strong>{{ $row['in_progress'] }}</strong></td>
                <td class="num c-over"><strong>{{ $row['overdue'] }}</strong></td>
                <td class="num c-due"><strong>{{ $row['due_today'] }}</strong></td>
                <td class="num c-cls"><strong>{{ $row['closed'] }}</strong></td>
                <td class="num"><strong>{{ $row['total'] }}</strong></td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align: center; color: #64748b;">No agent ticket data found in this department.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @endforeach

    @if(!empty($table_datas) && is_array($table_datas))
    <div class="section-title">Daily Activity (Selected Help Topic)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th class="num">Created</th>
                <th class="num">Closed</th>
                <th class="num">Reopened</th>
            </tr>
        </thead>
        <tbody>
            @foreach($table_datas as $td)
            <tr>
                <td>{{ $td->date ?? '-' }}</td>
                <td class="num">{{ $td->open ?? 0 }}</td>
                <td class="num">{{ $td->closed ?? 0 }}</td>
                <td class="num">{{ $td->reopened ?? 0 }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>
</html>
