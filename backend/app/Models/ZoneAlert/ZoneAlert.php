<?php

namespace App\Models\ZoneAlert;

use App\Enums\ZoneAlertSource;
use App\Enums\ZoneAlertStatus;
use App\Models\User\User;
use App\Models\Zone\Zone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['zone_id', 'source', 'status', 'triggered_at', 'presses', 'last_pressed_at', 'claimed_by', 'claimed_at', 'resolved_at', 'resolution_note'])]
// Aviso de un botón de zona (D27): anónimo, sin ningún dato de quién lo ha pulsado
class ZoneAlert extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ZoneAlertStatus::class,
            'source' => ZoneAlertSource::class,
            'presses' => 'integer',
            'last_pressed_at' => 'datetime',
            'triggered_at' => 'datetime',
            'claimed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }
}
