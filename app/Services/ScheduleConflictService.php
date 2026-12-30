<?php

namespace App\Services;

use App\Models\Schedule;

class ScheduleConflictService
{
    public function hasConflict(
        int $userId,
        string $day,
        string $startTime,
        string $endTime,
        ?int $ignoreScheduleId = null
    ): bool {
        return Schedule::query()
            ->where('user_id', $userId)
            ->where('day', $day)
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }
}
