<?php

namespace App\Models\WitnessReport;

use App\Enums\WitnessReportStatus;
use App\Models\Incident\Incident;
use App\Models\User\User;
use App\Models\Zone\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'zone_id',
    'what',
    'when_label',
    'description',
    'status',
    'reviewed_by',
    'converted_incident_id',
])]
class WitnessReport extends Model
{
    protected function casts(): array
    {
        return [
            'status' => WitnessReportStatus::class,
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function convertedIncident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'converted_incident_id');
    }
}
