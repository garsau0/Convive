<?php

namespace App\Models\LmsActivity;

use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Una foto por alumno y día de su actividad en Aules
#[Fillable([
    'student_id',
    'day',
    'last_access_at',
    'assignments_due',
    'assignments_submitted',
    'grade_percent',
    'synced_at',
])]
class LmsActivity extends Model
{
    protected $table = 'lms_activity';

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'last_access_at' => 'datetime',
            'assignments_due' => 'integer',
            'assignments_submitted' => 'integer',
            'grade_percent' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
