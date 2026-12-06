<?php

namespace App\Model\helpdesk\Project;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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
        'comment_reminder_enabled',
        'comment_reminder_mode',
        'comment_reminder_minutes',
        'comment_reminder_hours',
        'last_comment_reminder_at',
    ];

    protected $casts = [
        'start_date'               => 'date',
        'end_date'                 => 'date',
        'duration_days'            => 'integer',
        'duration_hours'           => 'float',
        'progress'                 => 'integer',
        'comment_reminder_enabled' => 'boolean',
        'comment_reminder_minutes' => 'integer',
        'comment_reminder_hours'   => 'integer',
        'last_comment_reminder_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_task_assignees', 'task_id', 'user_id')
            ->withTimestamps();
    }

    public function getAssigneeIds(): array
    {
        $ids = $this->assignees->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($ids) && !empty($this->assigned_to)) {
            $ids = [(int) $this->assigned_to];
        }

        return $ids;
    }

    public function allAssignees(): Collection
    {
        if ($this->assignees->isNotEmpty()) {
            return $this->assignees;
        }

        return $this->assignee ? collect([$this->assignee]) : collect();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_task_owners', 'task_id', 'user_id')
            ->withTimestamps();
    }

    public function getOwnerIds(): array
    {
        $ids = $this->owners->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($ids)) {
            $fallback = $this->project?->owner_id ?: $this->created_by;
            if ($fallback) {
                $ids = [(int) $fallback];
            }
        }

        return $ids;
    }

    public function allOwners(): Collection
    {
        if ($this->owners->isNotEmpty()) {
            return $this->owners;
        }
        if ($this->project && $this->project->owner) {
            return collect([$this->project->owner]);
        }

        return $this->creator ? collect([$this->creator]) : collect();
    }

    public function isOwner(int $userId): bool
    {
        return in_array($userId, $this->getOwnerIds(), true);
    }

    public function isVisibleToUser(User $user): bool
    {
        if ($user->role === 'admin' || $this->isOwner((int) $user->id) || (int) $this->created_by === (int) $user->id) {
            return true;
        }
        if ($this->project && $this->project->isOwner((int) $user->id)) {
            return true;
        }

        return in_array((int) $user->id, $this->getAssigneeIds(), true);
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

    public function pendingPercentage(): int
    {
        return max(0, 100 - (int) $this->progress);
    }

    public function isOverdue(): bool
    {
        return $this->end_date !== null
            && $this->status !== 'completed'
            && $this->end_date->lt(Carbon::today());
    }
}
