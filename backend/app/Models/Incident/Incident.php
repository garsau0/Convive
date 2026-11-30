<?php

namespace App\Models\Incident;

use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use App\Models\Zone\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Aviso verificado: lo registra una persona adulta con sesión. El anónimo es WitnessReport.
#[Fillable(['reporter_user_id', 'zone_id', 'type', 'note', 'occurred_at'])]
class Incident extends Model
{
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)->withPivot('role');
    }

    public function witnessReport(): HasOne
    {
        return $this->hasOne(WitnessReport::class, 'converted_incident_id');
    }
}
