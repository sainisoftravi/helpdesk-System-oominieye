<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Ticket Status & User-Wise Summary Report' }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f9; font-family: Arial, Helvetica, sans-serif; color:#1f2937;">
<?php
    $logoUrl = asset('lb-faveo/media/images/omni_logo.png');
    if (!empty($company->logo) && file_exists(public_path('uploads/company/' . $company->logo))) {
        $logoUrl = asset('uploads/company/' . $company->logo);
    }
    $counts = $report['counts'] ?? [];
    $filters = $report['filters'] ?? [];
    $userRows = $report['user_rows'] ?? [];
?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f9; padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="760" cellpadding="0" cellspacing="0" style="max-width:760px; width:100%; background:#ffffff; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;">
                <!-- Header -->
                <tr>
                    <td style="padding:20px 24px; border-bottom:3px solid #1e3a8a; background:#ffffff;">
                        <table width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td width="80" style="vertical-align:middle; width:80px;">
                                    <img src="{{ $logoUrl }}" alt="Company Logo" width="60" height="60" style="width:60px; height:60px; max-width:60px; max-height:60px; object-fit:contain; display:block;">
                                </td>
                                <td align="right" style="vertical-align:middle;">
                                    <div style="font-size:19px; font-weight:700; color:#1e3a8a; margin:0;">{{ $reportTitle ?? 'Ticket Status & User-Wise Report' }}</div>
                                    <div style="font-size:12px; color:#6b7280; margin-top:4px;">Generated: {{ $filters['generated'] ?? '' }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Greeting & Scope -->
                <tr>
                    <td style="padding:18px 24px 10px 24px;">
                        <p style="margin:0 0 10px 0; font-size:14px;">Hi <strong>{{ $recipientName ?? 'Team' }}</strong>,</p>
                        <table width="100%" cellpadding="8" cellspacing="0" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; font-size:13px;">
                            <tr>
                                <td width="50%"><strong>Department:</strong> {{ $filters['department'] ?? 'All Departments' }}</td>
                                <td width="50%"><strong>Date Range:</strong> {{ $filters['start_date'] ?? '' }} &mdash; {{ $filters['end_date'] ?? '' }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- 7 KPI Summary Cards -->
                <tr>
                    <td style="padding:12px 24px;">
                        <div style="font-size:14px; font-weight:700; color:#1e3a8a; border-left:4px solid #1e3a8a; padding-left:8px; margin-bottom:10px;">Ticket Status Summary</div>
                        <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse; text-align:center;">
                            <tr>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:10px 4px;">
                                    <div style="font-size:20px; font-weight:700; color:#2563eb;">{{ $counts['open'] ?? 0 }}</div>
                                    <div style="font-size:10px; color:#6b7280; font-weight:700; margin-top:3px;">OPEN</div>
                                </td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:10px 4px;">
                                    <div style="font-size:20px; font-weight:700; color:#0284c7;">{{ $counts['in_progress'] ?? 0 }}</div>
                                    <div style="font-size:10px; color:#6b7280; font-weight:700; margin-top:3px;">IN PROGRESS</div>
                                </td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:10px 4px;">
                                    <div style="font-size:20px; font-weight:700; color:#dc2626;">{{ $counts['overdue'] ?? 0 }}</div>
                                    <div style="font-size:10px; color:#6b7280; font-weight:700; margin-top:3px;">OVERDUE</div>
                                </td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:10px 4px;">
                                    <div style="font-size:20px; font-weight:700; color:#d97706;">{{ $counts['due_today'] ?? 0 }}</div>
                                    <div style="font-size:10px; color:#6b7280; font-weight:700; margin-top:3px;">DUE TODAY</div>
                                </td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:10px 4px;">
                                    <div style="font-size:20px; font-weight:700; color:#111827;">{{ $counts['created'] ?? 0 }}</div>
                                    <div style="font-size:10px; color:#6b7280; font-weight:700; margin-top:3px;">CREATED</div>
                                </td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:10px 4px;">
                                    <div style="font-size:20px; font-weight:700; color:#ea580c;">{{ $counts['reopened'] ?? 0 }}</div>
                                    <div style="font-size:10px; color:#6b7280; font-weight:700; margin-top:3px;">REOPENED</div>
                                </td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:10px 4px;">
                                    <div style="font-size:20px; font-weight:700; color:#16a34a;">{{ $counts['closed'] ?? 0 }}</div>
                                    <div style="font-size:10px; color:#6b7280; font-weight:700; margin-top:3px;">CLOSED</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                @if(!empty($report['priority_rows']))
                <!-- Priority-Wise Breakdown -->
                <tr>
                    <td style="padding:8px 24px 12px 24px;">
                        <div style="font-size:14px; font-weight:700; color:#1e3a8a; border-left:4px solid #1e3a8a; padding-left:8px; margin-bottom:8px;">Priority-Wise Ticket Breakdown</div>
                        <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse; font-size:12px;">
                            <thead>
                                <tr style="background:#1e3a8a; color:#ffffff;">
                                    <th align="left" style="padding:7px 8px; border:1px solid #1e3a8a;">Priority</th>
                                    <th align="center" style="padding:7px 4px; border:1px solid #1e3a8a;">Open</th>
                                    <th align="center" style="padding:7px 4px; border:1px solid #1e3a8a;">IN Progress</th>
                                    <th align="center" style="padding:7px 4px; border:1px solid #1e3a8a;">Overdue</th>
                                    <th align="center" style="padding:7px 4px; border:1px solid #1e3a8a;">Due Today</th>
                                    <th align="center" style="padding:7px 4px; border:1px solid #1e3a8a;">Unassigned</th>
                                    <th align="center" style="padding:7px 4px; border:1px solid #1e3a8a;">Closed</th>
                                    <th align="center" style="padding:7px 4px; border:1px solid #1e3a8a;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['priority_rows'] as $pr)
                                <tr>
                                    <td style="border:1px solid #e5e7eb; padding:6px 8px; font-weight:700;">
                                        <span style="display:inline-block; width:8px; height:8px; border-radius:2px; background:{{ $pr['color'] ?? '#64748b' }}; margin-right:4px;"></span>
                                        {{ $pr['name'] }}
                                    </td>
                                    <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#2563eb;">{{ $pr['open'] ?? 0 }}</td>
                                    <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#0284c7;">{{ $pr['in_progress'] ?? 0 }}</td>
                                    <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#dc2626;">{{ $pr['overdue'] ?? 0 }}</td>
                                    <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#d97706;">{{ $pr['due_today'] ?? 0 }}</td>
                                    <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#7c3aed;">{{ $pr['unassigned'] ?? 0 }}</td>
                                    <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#16a34a;">{{ $pr['closed'] ?? 0 }}</td>
                                    <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#111827;">{{ $pr['total'] ?? 0 }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>
                @endif

                <!-- Department-Wise Status & User Breakdown -->
                @foreach(($report['department_sections'] ?? []) as $deptSec)
                <?php $dc = $deptSec['counts'] ?? []; ?>
                <tr>
                    <td style="padding:10px 24px 16px 24px;">
                        <div style="font-size:14px; font-weight:700; color:#1e3a8a; border-left:4px solid #1e3a8a; padding-left:8px; margin-bottom:8px;">{{ $deptSec['department_name'] }} &mdash; Status &amp; User-Wise Breakdown</div>
                        <table width="100%" cellpadding="5" cellspacing="0" style="border-collapse:collapse; text-align:center; margin-bottom:10px;">
                            <tr>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:8px 3px;"><div style="font-size:16px; font-weight:700; color:#2563eb;">{{ $dc['open'] ?? 0 }}</div><div style="font-size:9px; color:#6b7280; font-weight:700;">OPEN</div></td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:8px 3px;"><div style="font-size:16px; font-weight:700; color:#0284c7;">{{ $dc['in_progress'] ?? 0 }}</div><div style="font-size:9px; color:#6b7280; font-weight:700;">IN PROGRESS</div></td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:8px 3px;"><div style="font-size:16px; font-weight:700; color:#dc2626;">{{ $dc['overdue'] ?? 0 }}</div><div style="font-size:9px; color:#6b7280; font-weight:700;">OVERDUE</div></td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:8px 3px;"><div style="font-size:16px; font-weight:700; color:#d97706;">{{ $dc['due_today'] ?? 0 }}</div><div style="font-size:9px; color:#6b7280; font-weight:700;">DUE TODAY</div></td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:8px 3px;"><div style="font-size:16px; font-weight:700; color:#16a34a;">{{ $dc['closed'] ?? 0 }}</div><div style="font-size:9px; color:#6b7280; font-weight:700;">CLOSED</div></td>
                                <td style="border:1px solid #e5e7eb; background:#f8fafc; padding:8px 3px;"><div style="font-size:16px; font-weight:700; color:#111827;">{{ $dc['total'] ?? 0 }}</div><div style="font-size:9px; color:#6b7280; font-weight:700;">TOTAL</div></td>
                            </tr>
                        </table>
                        <table width="100%" cellpadding="7" cellspacing="0" style="border-collapse:collapse; font-size:12px;">
                            <thead>
                                <tr style="background:#1e3a8a; color:#ffffff; text-align:left;">
                                    <th style="border:1px solid #1e3a8a;">Agent / User</th>
                                    <th align="center" style="border:1px solid #1e3a8a;">Open</th>
                                    <th align="center" style="border:1px solid #1e3a8a;">IN Progress</th>
                                    <th align="center" style="border:1px solid #1e3a8a;">Overdue</th>
                                    <th align="center" style="border:1px solid #1e3a8a;">Due Today</th>
                                    <th align="center" style="border:1px solid #1e3a8a;">Closed</th>
                                    <th align="center" style="border:1px solid #1e3a8a;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($deptSec['user_rows'] ?? []) as $idx => $row)
                                    <tr style="background:{{ $idx % 2 === 1 ? '#f8fafc' : '#ffffff' }};">
                                        <td style="border:1px solid #e5e7eb; font-weight:600;">{{ $row['name'] }}</td>
                                        <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#2563eb;">{{ $row['open'] }}</td>
                                        <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#0284c7;">{{ $row['in_progress'] }}</td>
                                        <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#dc2626;">{{ $row['overdue'] }}</td>
                                        <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#d97706;">{{ $row['due_today'] }}</td>
                                        <td align="center" style="border:1px solid #e5e7eb; font-weight:700; color:#16a34a;">{{ $row['closed'] }}</td>
                                        <td align="center" style="border:1px solid #e5e7eb; font-weight:700;">{{ $row['total'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" align="center" style="border:1px solid #e5e7eb; color:#6b7280; padding:12px;">No agent ticket activity in this department.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </td>
                </tr>
                @endforeach

                <!-- Footer -->
                <tr>
                    <td style="padding:14px 24px; background:#f8fafc; border-top:1px solid #e5e7eb; font-size:12px; color:#6b7280;">
                        <div>Kind Regards, <strong>{{ $company->company_name ?? 'oomnieye Digital Twin Solutions' }}</strong></div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
