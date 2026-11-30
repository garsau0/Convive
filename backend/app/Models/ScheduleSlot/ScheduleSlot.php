<?php

namespace App\Models\ScheduleSlot;

use App\Enums\ScheduleKind;
use App\Models\Student\Student;
use App\Models\Zone\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'weekday', 'starts_at', 'ends_at', 'kind', 'title', 'pictogram_url', 'zone_id'])]
class ScheduleSlot extends Model
{
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'kind' => ScheduleKind::class,
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
