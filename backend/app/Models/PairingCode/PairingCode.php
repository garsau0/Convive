<?php

namespace App\Models\PairingCode;

use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'code_hash', 'reusable', 'expires_at', 'used_at'])]
#[Hidden(['code_hash'])]
class PairingCode extends Model
{
    protected function casts(): array
    {
        return [
            'reusable' => 'boolean',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
