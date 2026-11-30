<?php

namespace App\Models\AiSummary;

use App\Enums\SummarySource;
use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'content', 'source', 'model'])]
class AiSummary extends Model
{
    protected function casts(): array
    {
        return [
            'source' => SummarySource::class,
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
