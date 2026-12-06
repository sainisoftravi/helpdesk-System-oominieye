<?php

namespace App\Model\helpdesk\Project;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkShift extends Model
{
    protected $table = 'work_shifts';

    protected $fillable = [
        'name',
        'country',
        'timezone',
        'start_time',
        'end_time',
        'working_days',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'work_shift_id');
    }

    public function getWorkingDaysArray(): array
    {
        return collect(explode(',', (string) $this->working_days))
            ->map(fn ($d) => (int) trim($d))
            ->filter(fn ($d) => $d >= 1 && $d <= 7)
            ->values()
            ->all();
    }

    public function workingDaysLabel(): string
    {
        $map = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
        $labels = array_map(fn ($d) => $map[$d] ?? '', $this->getWorkingDaysArray());
        return implode(', ', array_filter($labels));
    }

    public function isWorkingDay(Carbon $localNow): bool
    {
        // Carbon::dayOfWeekIso: 1=Mon .. 7=Sun
        return in_array($localNow->dayOfWeekIso, $this->getWorkingDaysArray(), true);
    }

    public function isWithinShift(Carbon $utcNow = null): bool
    {
        $localNow = ($utcNow ? $utcNow->copy() : Carbon::now('UTC'))->setTimezone($this->timezone ?: 'UTC');
        if (!$this->isWorkingDay($localNow)) {
            return false;
        }
        $start = $localNow->copy()->setTimeFromTimeString(($this->start_time ?: '09:00') . ':00');
        $end = $localNow->copy()->setTimeFromTimeString(($this->end_time ?: '18:00') . ':00');

        return $localNow->betweenIncluded($start, $end);
    }

    public function isInBeforeEndWindow(int $minutesBefore, Carbon $utcNow = null): bool
    {
        $localNow = ($utcNow ? $utcNow->copy() : Carbon::now('UTC'))->setTimezone($this->timezone ?: 'UTC');
        if (!$this->isWorkingDay($localNow)) {
            return false;
        }
        $end = $localNow->copy()->setTimeFromTimeString(($this->end_time ?: '18:00') . ':00');
        $windowStart = $end->copy()->subMinutes(max(5, $minutesBefore));

        return $localNow->betweenIncluded($windowStart, $end);
    }
}
