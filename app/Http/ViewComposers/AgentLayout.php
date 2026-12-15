<?php

namespace App\Http\ViewComposers;

use App\Model\helpdesk\Agent\Department;
use App\Model\helpdesk\Email\Emails;
use App\Model\helpdesk\Settings\CommonSettings;
use App\Model\helpdesk\Settings\Company;
use App\Model\helpdesk\Ticket\Tickets;
use App\User;
use Auth;
use Illuminate\View\View;

class AgentLayout
{
    /**
     * The company settings model.
     *
     * @var Company
     */
    protected $company;

    protected $users;

    protected $tickets;

    protected $department;

    /**
     * Create a new profile composer.
     *
     * @param
     *
     * @return void
     */
    public function __construct(Company $company, User $users, Tickets $tickets, Department $department, Emails $emails, CommonSettings $common_settings)
    {
        $this->company = $company;
        $this->auth = Auth::user();
        $this->users = $users;
        $this->tickets = $tickets;
        $this->department = $department;
        $this->emails = $emails;
        $this->common_settings = $common_settings;
    }

    /**
     * Bind data to the view.
     *
     * @param View $view
     *
     * @return void
     */
    public function compose(View $view)
    {
        static $memoized = [];
        $uid = (int) \Auth::id();

        if (!isset($memoized[$uid])) {
            $notifications = \App\Http\Controllers\Common\NotificationController::getNotifications();
            $company = \Cache::remember('agent_layout_company_1', 60, fn () => $this->company->find(1) ?? $this->company);
            $mailConfigured = \Cache::remember('agent_layout_mail_cfg', 60, fn () => $this->getEmailConfig());
            $dummyInstall = \Cache::remember('agent_layout_dummy_cfg', 60, fn () => $this->getDummyDataInstallation());

            $memoized[$uid] = [
                'company'              => $company,
                'notifications'        => $notifications,
                'unread_notifications' => \App\Model\helpdesk\Notification\UserNotification::where('user_id', $uid)->where('is_read', 0)->count(),
                'myticket'             => $this->myTicket(),
                'unassigned'           => $this->unassigned(),
                'followup_ticket'      => $this->followupTicket(),
                'deleted'              => $this->deleted(),
                'tickets'              => $this->inbox(),
                'department'           => $this->departments(),
                'overdues'             => $this->overdues(),
                'due_today'            => $this->getDueToday(),
                'is_mail_conigured'    => $mailConfigured,
                'dummy_installation'   => $dummyInstall,
            ];
        }

        $view->with($memoized[$uid]);
    }

    public function users()
    {
        return $this->users->select('id', 'profile_pic');
    }

    public function tickets()
    {
        return $this->tickets->select('id', 'ticket_number');
    }

    public function departments()
    {
        $array = [];
        $tickets = $this->tickets;
        $authUser = \Auth::user();
        if ($authUser && $authUser->role == 'agent') {
            $tickets = $tickets->where('tickets.dept_id', '=', $authUser->primary_dpt);
        } elseif ($authUser && $authUser->role == 'director') {
            $dirDepts = $authUser->directorDepartmentIds();
            if (!empty($dirDepts)) {
                $tickets = $tickets->whereIn('tickets.dept_id', $dirDepts);
            }
        }
        $tickets = $tickets
                ->leftJoin('department as dep', 'tickets.dept_id', '=', 'dep.id')
                ->leftJoin('ticket_status', 'tickets.status', '=', 'ticket_status.id')
                ->select('dep.name as name', 'ticket_status.name as status', \DB::raw('COUNT(ticket_status.name) as count'))
                ->groupBy('dep.name', 'ticket_status.name')
                ->get();
        $grouped = $tickets->groupBy('name');
        $status = [];
        foreach ($grouped as $key => $group) {
            $status[$key] = $group->keyBy('status');
        }

        return collect($status);
    }

    public function myTicket()
    {
        $ticket = $this->tickets();
        if (in_array($this->auth->role, ['admin', 'agent', 'director'], true)) {
            return $ticket->where('assigned_to', $this->auth->id)
                    ->whereIn('status', getStatusArray('open'));
        }
    }

    public function unassigned()
    {
        $ticket = $this->tickets();
        if ($this->auth->role == 'admin') {
            return $this->whereUnassigned($ticket)
                    ->whereIn('status', getStatusArray('open'))
                    ->select('id');
        } elseif ($this->auth->role == 'director') {
            $dirDepts = $this->auth->directorDepartmentIds();
            if (!empty($dirDepts)) {
                $ticket = $ticket->whereIn('dept_id', $dirDepts);
            }

            return $this->whereUnassigned($ticket)
                    ->whereIn('status', getStatusArray('open'))
                    ->select('id');
        } elseif ($this->auth->role == 'agent') {
            return $this->whereUnassigned($ticket)
                    ->whereIn('status', getStatusArray('open'))
                    ->where('dept_id', '=', $this->auth->primary_dpt)
                    ->select('id');
        }
    }

    public function followupTicket()
    {
        $ticket = $this->tickets();
        if (in_array($this->auth->role, ['admin', 'agent', 'director'], true)) {
            return scopeTicketsVisibleToAgent($ticket->whereIn('status', getStatusArray('open'))->where('follow_up', '1'), $this->auth)->select('id');
        }
    }

    public function deleted()
    {
        return scopeTicketsVisibleToAgent(
            $this->tickets()->whereIn('status', getStatusArray('deleted')),
            $this->auth
        )->select('id');
    }

    public function inbox()
    {
        // same status set as the inbox table (FilterController::showPage)
        return scopeTicketsVisibleToAgent($this->tickets(), $this->auth)
            ->whereIn('tickets.status', getStatusArray('open'));
    }

    /**
     * Matches the "assigned = 0" filter of the ticket table: no team and no agent.
     *
     * @param \Illuminate\Database\Eloquent\Builder<Tickets> $ticket
     *
     * @return \Illuminate\Database\Eloquent\Builder<Tickets>
     */
    protected function whereUnassigned($ticket)
    {
        return $ticket->where(function ($query) {
            $query->where('team_id', '=', 0)->orWhereNull('team_id');
        })->where(function ($query) {
            $query->where('assigned_to', '=', 0)->orWhereNull('assigned_to');
        });
    }

    public function overdues()
    {
        return scopeTicketsOverdue(
            scopeTicketsVisibleToAgent($this->tickets(), $this->auth)
                ->whereIn('status', getStatusArray('open'))
        )->select('tickets.id');
    }

    public function getDueToday()
    {
        return scopeTicketsDueToday(
            scopeTicketsVisibleToAgent($this->tickets(), $this->auth)
                ->whereIn('status', getStatusArray('open'))
        );
    }

    /**
     * @category function to check configured mails
     *
     * @var
     *
     * @return bool true/false
     */
    public function getEmailConfig()
    {
        $emails = $this->emails->where('sending_status', '=', 1)->where('fetching_status', '=', 1)->count();
        if ($emails >= 1) {
            return true;
        }

        return false;
    }

    /**
     * @category function to check if dummy data is installed in the system or not
     *
     * @param null
     *
     * @return builder
     */
    public function getDummyDataInstallation()
    {
        $return_collection = $this->common_settings->select('status')->where('option_name', '=', 'dummy_data_installation')->first();
        if (!$return_collection) {
            $return_collection = collect(['status' => 0]);

            return $return_collection['status'];
        }

        return $return_collection->status;
    }
}
