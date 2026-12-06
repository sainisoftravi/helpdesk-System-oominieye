<?php

namespace App\Model\helpdesk\Project;

use App\Model\helpdesk\Agent\Department;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectReportTrigger extends Model
{
    protected $table = 'project_report_triggers';

    protected $fillable = [
        'name',
        'trigger_type',
        'frequency',
        'run_time',
        'day_of_week',
        'day_of_month',
        'project_id',
        'department_id',
        'days_threshold',
        'recipient_mode',
        'recipient_emails',
        'is_active',
        'created_by',
        'last_run_at',
        'last_status',
    ];

    protected $casts = [
        'day_of_week'    => 'integer',
        'day_of_month'   => 'integer',
        'days_threshold' => 'integer',
        'is_active'      => 'boolean',
        'last_run_at'    => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
