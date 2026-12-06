<?php

namespace App\Model\helpdesk\Project;

use App\Model\helpdesk\Agent\Department;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Project extends Model
{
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
    ];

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
