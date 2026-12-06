<?php

namespace App\Model\helpdesk\Project;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectTask extends Model
{
    protected $table = 'project_tasks';

    protected $fillable = [
        'project_id',
        'task_code',
        'title',
        'description',
        'assigned_to',
        'created_by',
        'start_date',
        'end_date',
        'duration_days',
        'duration_hours',
        'status',
        'priority',
        'progress',
    ];

    protected $casts = [
        'start_date'     => 'date',
        'end_date'       => 'date',
        'duration_days'  => 'integer',
        'duration_hours' => 'float',
        'progress'       => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProjectTaskComment::class, 'task_id')->orderBy('created_at', 'asc');
    }

    public static function calculateDurationDays(?string $startDate, ?string $endDate): ?int
    {
        if (!$startDate || !$endDate) {
            return null;
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        if ($end->lt($start)) {
            return null;
        }

        return $start->diffInDays($end) + 1;
    }

    public function isOverdue(): bool
    {
        return $this->end_date !== null
            && $this->status !== 'completed'
            && $this->end_date->lt(Carbon::today());
    }
}
