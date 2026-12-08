<?php

namespace App\Model\helpdesk\Project;

use App\Model\helpdesk\Agent\Department;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Project extends Model
{
    use SoftDeletes;
    protected $table = 'projects';

    protected $fillable = [
        'name',
        'code',
        'description',
        'status',
        'owner_id',
        'department_id',
        'start_date',
        'end_date',
        'deleted_by',
    ];

    public function deletedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'project_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_owners', 'project_id', 'user_id')
            ->withTimestamps();
    }

    public function taskCreators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_task_creators', 'project_id', 'user_id')
            ->withTimestamps();
    }

    public function getTaskCreatorIds(): array
    {
        return $this->taskCreators->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function canUserCreateTask(User $user): bool
    {
        return $user->isProjectAdmin()
            || $this->isOwner((int) $user->id)
            || in_array((int) $user->id, $this->getTaskCreatorIds(), true);
    }

    public function getOwnerIds(): array
    {
        $ids = $this->owners->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($ids) && !empty($this->owner_id)) {
            $ids = [(int) $this->owner_id];
        }

        return $ids;
    }

    public function allOwners(): Collection
    {
        if ($this->owners->isNotEmpty()) {
            return $this->owners;
        }

        return $this->owner ? collect([$this->owner]) : collect();
    }

    public function isOwner(int $userId): bool
    {
        return in_array($userId, $this->getOwnerIds(), true);
    }

    public function scopeVisibleToUser($query, User $user)
    {
        if ($user->isProjectAdmin()) {
            return $query;
        }

        $uid = (int) $user->id;

        return $query->where(function ($q) use ($uid) {
            $q->where('owner_id', $uid)
              ->orWhereHas('owners', fn ($oq) => $oq->where('users.id', $uid))
              ->orWhereHas('taskCreators', fn ($tcq) => $tcq->where('users.id', $uid))
              ->orWhereHas('tasks', function ($tq) use ($uid) {
                  $tq->where('assigned_to', $uid)
                     ->orWhere('created_by', $uid)
                     ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $uid))
                     ->orWhereHas('owners', fn ($owq) => $owq->where('users.id', $uid));
              });
        });
    }

    public function isVisibleToUser(User $user): bool
    {
        if ($user->isProjectAdmin() || $this->isOwner((int) $user->id) || in_array((int) $user->id, $this->getTaskCreatorIds(), true)) {
            return true;
        }

        $uid = (int) $user->id;

        return $this->tasks()
            ->where(function ($tq) use ($uid) {
                $tq->where('assigned_to', $uid)
                   ->orWhere('created_by', $uid)
                   ->orWhereHas('assignees', fn ($aq) => $aq->where('users.id', $uid))
                   ->orWhereHas('owners', fn ($owq) => $owq->where('users.id', $uid));
            })
            ->exists();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function completionPercentage(): int
    {
        $total = $this->relationLoaded('tasks') ? $this->tasks->count() : $this->tasks()->count();
        if ($total === 0) {
            return 0;
        }
        $sum = $this->relationLoaded('tasks')
            ? $this->tasks->sum('progress')
            : (int) $this->tasks()->sum('progress');

        return (int) round($sum / $total);
    }

    public function pendingPercentage(): int
    {
        $total = $this->relationLoaded('tasks') ? $this->tasks->count() : $this->tasks()->count();
        if ($total === 0) {
            return 0;
        }

        return max(0, 100 - $this->completionPercentage());
    }
}
