<?php

namespace App\Models\ScheduleSlot\UseCases;

use App\Models\ScheduleSlot\ScheduleSlot;
use App\Models\Student\Student;
use App\Models\Zone\Zone;
use Carbon\CarbonInterface;

class ScheduleSlotUseCases
{
    public function zoneAt(Student $student, CarbonInterface $moment): ?Zone
    {
        $local = $moment->copy()->setTimezone(config('app.school_timezone'));
        $time = $local->format('H:i');

        return ScheduleSlot::query()
            ->where('student_id', $student->id)
            ->where('weekday', $local->dayOfWeekIso)
            ->where('starts_at', '<=', $time)
            ->where('ends_at', '>', $time)
            ->whereNotNull('zone_id')
            ->first()
            ?->zone;
    }
}
