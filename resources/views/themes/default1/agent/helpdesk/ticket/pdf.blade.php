<!DOCTYPE html>
<html>
<head>
    <title>Ticket #{{ $pdfData['ticket_number'] }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 18px 22px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0284c7;
            padding-bottom: 10px;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
        }
        .company-logo {
            max-height: 55px;
            width: auto;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #0369a1;
            text-align: right;
        }
        .doc-meta {
            font-size: 10px;
            color: #64748b;
            text-align: right;
            margin-top: 2px;
        }
        .ticket-subject {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin: 8px 0 8px 0;
        }
        .sla-bar {
            width: 100%;
            background: #0ea5e9;
            color: #ffffff;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .sla-bar td {
            padding: 7px 8px;
            width: 25%;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 10px;
        }
        .details-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .lbl {
            background: #f8fafc;
            font-weight: bold;
            width: 18%;
            color: #334155;
        }
        .val {
            width: 32%;
        }
        .text-assigned {
            color: #16a34a;
            font-weight: bold;
        }
        .text-unassigned {
            color: #dc2626;
            font-weight: bold;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin: 12px 0 8px 0;
            border-left: 3px solid #0284c7;
            padding-left: 6px;
        }
        .thread-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .thread-head {
            background: #f1f5f9;
            padding: 5px 8px;
            border-bottom: 1px solid #cbd5e1;
            font-size: 10px;
        }
        .thread-internal .thread-head {
            background: #fef3c7;
        }
        .thread-body {
            padding: 8px;
            font-size: 10px;
            line-height: 1.45;
            word-wrap: break-word;
        }
        .badge {
            display: inline-block;
            padding: 1px 5px;
            font-size: 9px;
            border-radius: 3px;
            font-weight: bold;
            background: #e2e8f0;
            color: #334155;
        }
        .badge-internal {
            background: #f59e0b;
            color: #ffffff;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 45%;">
                @if(!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" class="company-logo" alt="Logo" />
                @else
                    <span style="font-size: 16px; font-weight: bold; color: #0369a1;">
                        {{ ($system && $system->name) ? $system->name : 'Helpdesk Support' }}
                    </span>
                @endif
            </td>
            <td style="width: 55%;">
                <div class="doc-title">Ticket Details &mdash; #{{ $pdfData['ticket_number'] }}</div>
                <div class="doc-meta">Generated: {{ $pdfData['generated_at'] }}</div>
            </td>
        </tr>
    </table>

    <div class="ticket-subject">{{ $pdfData['title'] }}</div>

    <table class="sla-bar">
        <tr>
            <td><strong>SLA Plan:</strong> {{ $pdfData['sla'] }}</td>
            <td><strong>Created:</strong> {{ $pdfData['created_at'] }}</td>
            <td><strong>Due Date:</strong> {{ $pdfData['duedate'] }}</td>
            <td><strong>Last Response:</strong> {{ $pdfData['last_response'] }}</td>
        </tr>
    </table>

    <table class="details-table">
        <tr>
            <td class="lbl">Status</td>
            <td class="val">{{ $pdfData['status'] }}</td>
            <td class="lbl">Source</td>
            <td class="val">{{ $pdfData['source'] }}</td>
        </tr>
        <tr>
            <td class="lbl">Priority</td>
            <td class="val">{{ $pdfData['priority'] }}</td>
            <td class="lbl">Help Topic</td>
            <td class="val">{{ $pdfData['helptopic'] }}</td>
        </tr>
        <tr>
            <td class="lbl">Department</td>
            <td class="val">{{ $pdfData['department'] }}</td>
            <td class="lbl">Last Message</td>
            <td class="val">{{ $pdfData['last_message'] }}</td>
        </tr>
        <tr>
            <td class="lbl">Assigned To</td>
            <td class="val">
                <span class="{{ $pdfData['is_unassigned'] ? 'text-unassigned' : 'text-assigned' }}">
                    {{ $pdfData['assigned_to'] }}
                </span>
            </td>
            <td class="lbl">Organization</td>
            <td class="val">{{ $pdfData['organization'] }}</td>
        </tr>
        <tr>
            <td class="lbl">Requester (Client)</td>
            <td class="val" colspan="3">
                <strong>{{ $pdfData['client_name'] }}</strong>
                &nbsp;({{ $pdfData['client_email'] }})
                @if(!empty($pdfData['client_phone']))
                    &nbsp;|&nbsp; Phone: {{ $pdfData['client_phone'] }}
                @endif
            </td>
        </tr>
    </table>

    <div class="section-title">Conversation &amp; Activity History ({{ $threads->count() }})</div>
    @forelse($threads as $thread)
        @php
            $tUser = $thread->user;
            $authorName = $tUser ? (trim($tUser->first_name . ' ' . $tUser->last_name) ?: $tUser->user_name) : 'System';
            $roleLabel = $thread->is_internal ? 'Internal Note' : ($tUser ? ucfirst($tUser->role) : 'System');
            $tTime = $thread->created_at ? \Carbon\Carbon::parse($thread->created_at, 'UTC')->tz($userTz)->format('d M Y H:i') : '';
        @endphp
        <div class="thread-box {{ $thread->is_internal ? 'thread-internal' : '' }}">
            <div class="thread-head">
                <strong>{{ $authorName }}</strong>
                <span class="badge {{ $thread->is_internal ? 'badge-internal' : '' }}">{{ $roleLabel }}</span>
                <span style="float: right; color: #64748b;">{{ $tTime }}</span>
            </div>
            <div class="thread-body">
                {!! $thread->inlineAttachment($thread->body) !!}
            </div>
        </div>
    @empty
        <p style="color: #64748b;">No conversation messages found.</p>
    @endforelse
</body>
</html>
