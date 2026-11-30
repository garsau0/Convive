<?php

namespace App\Models\CheckIn;

use App\Enums\Emotion;
use App\Enums\Moment;
use App\Models\Student\Student;
use App\Models\Zone\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'emotion', 'moment', 'zone_id'])]
class CheckIn extends Model
{
    protected function casts(): array
    {
        return [
            'emotion' => Emotion::class,
            'moment' => Moment::class,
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
