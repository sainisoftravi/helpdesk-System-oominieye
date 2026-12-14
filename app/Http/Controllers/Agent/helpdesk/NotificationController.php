<?php

namespace App\Http\Controllers\Agent\helpdesk;

use App\Http\Controllers\Common\PhpMailController;
use App\Http\Controllers\Controller;
use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Settings\Company;
use App\Model\helpdesk\Settings\Email;
use App\Model\helpdesk\Utility\Log_notification;
use App\Model\MailJob\Condition;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

/**
 * NotificationController
 * Sends Daily & Weekly Ticket Status & User-Wise Summary Reports via email.
 */
class NotificationController extends Controller
{
    public function __construct(PhpMailController $PhpMailController)
    {
        $this->PhpMailController = $PhpMailController;
    }

    /**
     * Triggered by legacy notification cron (`report:send`).
     */
    public function send_notification()
    {
        $email = Email::where('id', '=', '1')->first();
        if (!$email || (int) $email->notification_cron !== 1) {
            return 0;
        }

        $condition = (new Condition())->getConditionValue('notification');
        $mode = (($condition['condition'] ?? '') === 'weekly') ? 'weekly' : 'daily';

        $send = $this->sendConfiguredReports($mode);
        Log_notification::create(['log' => 'NOT-1']);

        return $send;
    }

    /**
     * Triggered every 15 minutes (`report:send --mode=auto`) to evaluate configured Daily and Weekly schedules in IST.
     */
    public function sendDueScheduledReports(): int
    {
        $settings = self::getReportSettings();
        $nowIst = Carbon::now('Asia/Kolkata');
        $todayStr = $nowIst->format('Y-m-d');
        $currentTime = $nowIst->format('H:i');
        $currentDow = (string) $nowIst->dayOfWeek;
        $sentTotal = 0;

        if ($settings['daily_enabled'] === '1' && $currentTime >= $settings['daily_time'] && $settings['last_daily_date'] !== $todayStr) {
            $sentTotal += $this->sendConfiguredReports('daily');
            self::saveReportSetting('ticket_report_last_daily_date', $todayStr);
        }

        if ($settings['weekly_enabled'] === '1' && (string) $settings['weekly_day'] === $currentDow && $currentTime >= $settings['weekly_time'] && $settings['last_weekly_date'] !== $todayStr) {
            $sentTotal += $this->sendConfiguredReports('weekly');
            self::saveReportSetting('ticket_report_last_weekly_date', $todayStr);
        }

        return $sentTotal;
    }

    /**
     * Build and email branded Ticket Status & User-Wise Summary Reports for the given mode ('daily' or 'weekly').
     */
    public function sendConfiguredReports(string $mode = 'daily', ?string $testEmail = null): int
    {
        $company = Company::where('id', '=', '1')->first();
        $nowIst = Carbon::now('Asia/Kolkata');
        $endAt = $nowIst->copy()->endOfDay();
        $startAt = ($mode === 'weekly')
            ? $nowIst->copy()->subDays(6)->startOfDay()
            : $nowIst->copy()->startOfDay();
        $reportTitle = ($mode === 'weekly')
            ? 'Weekly Ticket Status & User-Wise Report'
            : 'Daily Ticket Status & User-Wise Report';

        if (!empty($testEmail)) {
            $report = ReportController::computeSummaryData('all', 'all', 'all', $startAt, $endAt);
            return $this->deliverReportEmail($company, $testEmail, 'Admin', $reportTitle, $report);
        }

        $settings = self::getReportSettings();
        $sent = 0;
        $deliveredKeys = [];

        $sendOnce = function (string $toEmail, string $toName, $deptId) use ($company, $reportTitle, $startAt, $endAt, &$sent, &$deliveredKeys) {
            $cleanEmail = strtolower(trim($toEmail));
            $scopeKey = $cleanEmail . '|' . (string) $deptId;
            if ($cleanEmail === '' || isset($deliveredKeys[$scopeKey])) {
                return;
            }
            $deliveredKeys[$scopeKey] = true;
            $report = ReportController::computeSummaryData($deptId, 'all', 'all', $startAt, $endAt);
            $sent += $this->deliverReportEmail($company, $toEmail, $toName, $reportTitle, $report);
        };

        // 1. Admins & Super Admins (All Departments)
        $admins = User::whereIn('role', ['super_admin', 'admin'])->where('active', '=', 1)->get();
        foreach ($admins as $admin) {
            if (!empty($admin->email)) {
                $name = trim($admin->first_name . ' ' . $admin->last_name) ?: $admin->user_name;
                $sendOnce($admin->email, $name, 'all');
            }
        }

        // 2. Department Leads / Managers (optional checkbox in Admin Cron)
        if ($settings['send_dept_leads'] === '1') {
            $depts = Department::all();
            foreach ($depts as $dept) {
                if (!empty($dept->manager)) {
                    $lead = User::where('id', '=', $dept->manager)->where('active', '=', 1)->first();
                    if ($lead && !empty($lead->email)) {
                        $leadName = trim($lead->first_name . ' ' . $lead->last_name) ?: $lead->user_name;
                        $sendOnce($lead->email, $leadName, (int) $dept->id);
                    }
                }
            }
        }

        // 3. External & Custom Recipients configured in Admin Cron
        foreach ($settings['recipients'] as $rec) {
            $email = trim((string) ($rec['email'] ?? ''));
            $freq = $rec['frequency'] ?? 'daily';
            $deptId = $rec['department_id'] ?? 'all';
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if ($freq !== 'both' && $freq !== $mode) {
                continue;
            }
            $sendOnce($email, $email, $deptId);
        }

        return $sent;
    }

    private function deliverReportEmail($company, string $toEmail, string $toName, string $reportTitle, array $report): int
    {
        try {
            $contents = View::make('emails.notifications.ticket-summary-report', [
                'company'       => $company,
                'recipientName' => $toName,
                'reportTitle'   => $reportTitle,
                'report'        => $report,
            ])->render();

            $from = $this->PhpMailController->mailfrom('1', '0');
            $to = ['name' => $toName, 'email' => $toEmail];
            $message = [
                'subject'  => $reportTitle . ' (' . ($report['filters']['department'] ?? 'All Departments') . ')',
                'scenario' => null,
                'body'     => $contents,
            ];

            $res = $this->PhpMailController->sendEmail($from, $to, $message);
            return $res ? 1 : 0;
        } catch (\Throwable $e) {
            \Log::warning('Failed sending summary report email: ' . $e->getMessage());
            return 0;
        }
    }

    public static function getReportSettings(): array
    {
        $keys = [
            'ticket_report_daily_enabled',
            'ticket_report_daily_time',
            'ticket_report_weekly_enabled',
            'ticket_report_weekly_day',
            'ticket_report_weekly_time',
            'ticket_report_send_dept_leads',
            'ticket_report_recipients',
            'ticket_report_last_daily_date',
            'ticket_report_last_weekly_date',
        ];
        $rows = DB::table('project_settings')->whereIn('setting_key', $keys)->pluck('setting_value', 'setting_key')->toArray();
        $recipients = json_decode((string) ($rows['ticket_report_recipients'] ?? '[]'), true);
        if (!is_array($recipients)) {
            $recipients = [];
        }

        return [
            'daily_enabled'    => (string) ($rows['ticket_report_daily_enabled'] ?? '0'),
            'daily_time'       => (string) ($rows['ticket_report_daily_time'] ?? '09:00'),
            'weekly_enabled'   => (string) ($rows['ticket_report_weekly_enabled'] ?? '0'),
            'weekly_day'       => (string) ($rows['ticket_report_weekly_day'] ?? '1'),
            'weekly_time'      => (string) ($rows['ticket_report_weekly_time'] ?? '09:00'),
            'send_dept_leads'  => (string) ($rows['ticket_report_send_dept_leads'] ?? '0'),
            'recipients'       => $recipients,
            'last_daily_date'  => (string) ($rows['ticket_report_last_daily_date'] ?? ''),
            'last_weekly_date' => (string) ($rows['ticket_report_last_weekly_date'] ?? ''),
        ];
    }

    public static function saveReportSetting(string $key, string $value): void
    {
        DB::table('project_settings')->updateOrInsert(
            ['setting_key' => $key],
            ['setting_value' => $value, 'updated_at' => now(), 'created_at' => now()]
        );
    }
}
