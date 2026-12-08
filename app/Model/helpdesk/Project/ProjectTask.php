<?php

namespace App\Model\helpdesk\Project;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class ProjectTask extends Model
{
    use SoftDeletes;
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
        'deleted_by',
    ];

    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    protected $casts = [
        'duration_days'            => 'integer',
        'duration_hours'           => 'float',
        'progress'                 => 'integer',
        'comment_reminder_enabled' => 'boolean',
        'comment_reminder_minutes' => 'integer',
        'comment_reminder_hours'   => 'integer',
        'last_comment_reminder_at' => 'datetime',
    ];

    public function getStartDateAttribute($value): ?Carbon
    {
        return $this->parseValidDate($value);
    }

    public function getEndDateAttribute($value): ?Carbon
    {
        return $this->parseValidDate($value);
    }

    public function setStartDateAttribute($value): void
    {
        $parsed = $this->parseValidDate($value);
        $this->attributes['start_date'] = $parsed ? $parsed->format('Y-m-d') : null;
    }

    public function setEndDateAttribute($value): void
    {
        $parsed = $this->parseValidDate($value);
        $this->attributes['end_date'] = $parsed ? $parsed->format('Y-m-d') : null;
    }

    private function parseValidDate($value): ?Carbon
    {
        if (empty($value) || $value === '0000-00-00' || str_starts_with((string) $value, '-0001')) {
            return null;
        }
        try {
            $dt = $value instanceof Carbon ? $value->copy() : Carbon::parse($value);
            if ($dt->year < 1970) {
                return null;
            }
            return $dt->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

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
        if ($user->isProjectAdmin() || $this->isOwner((int) $user->id) || (int) $this->created_by === (int) $user->id) {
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

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectTaskAttachment::class, 'task_id')->orderByDesc('created_at');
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

        return max(1, $start->diffInDays($end));
    }

    public static function parseDurationString(?string $input): array
    {
        $raw = strtolower(trim((string) $input));
        if ($raw === '') {
            return ['days' => null, 'hours' => null];
        }

        $days = null;
        $hours = null;

        if (preg_match('/(\d+(?:\.\d+)?)\s*d\b/', $raw, $m)) {
            $days = max(1, (int) round((float) $m[1]));
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*h\b/', $raw, $m)) {
            $hours = max(0.0, (float) $m[1]);
        }
        if ($days === null && $hours === null && is_numeric($raw)) {
            $days = max(1, (int) round((float) $raw));
        }

        return ['days' => $days, 'hours' => $hours];
    }

    public function formatDuration(): string
    {
        $parts = [];
        if ($this->duration_days) {
            $parts[] = $this->duration_days . 'd';
        }
        if ($this->duration_hours) {
            $h = fmod((float) $this->duration_hours, 1.0) === 0.0
                ? (string) (int) $this->duration_hours
                : (string) $this->duration_hours;
            $parts[] = $h . 'h';
        }

        return implode(' ', $parts);
    }

    public static function calculateEndDateFromDuration(?string $startDate, ?int $days, ?float $hours): ?string
    {
        if (!$startDate) {
            return null;
        }

        $addDays = null;
        if ($days !== null && $days >= 1) {
            $addDays = $days;
        } elseif ($hours !== null && $hours > 0) {
            $addDays = $hours <= 8 ? 0 : (int) ceil($hours / 8);
        }

        if ($addDays === null) {
            return null;
        }

        return Carbon::parse($startDate)->startOfDay()->addDays($addDays)->format('Y-m-d');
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
