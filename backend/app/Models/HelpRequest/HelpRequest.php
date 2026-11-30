<?php

namespace App\Models\HelpRequest;

use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use App\Enums\HelpStatus;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\Zone\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'level',
    'status',
    'source',
    'zone_id',
    'target_user_id',
    'responder_user_id',
    'seen_at',
    'on_the_way_at',
    'resolved_at',
    'cancelled_at',
    'resolution_note',
])]
class HelpRequest extends Model
{
    protected function casts(): array
    {
        return [
            'level' => HelpLevel::class,
            'status' => HelpStatus::class,
            'source' => HelpSource::class,
            'seen_at' => 'datetime',
            'on_the_way_at' => 'datetime',
            'resolved_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responder_user_id');
    }
}
