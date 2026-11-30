<?php

namespace App\Models\Zone;

use App\Enums\ZoneType;
use App\Models\CheckIn\CheckIn;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Incident\Incident;
use App\Models\WitnessReport\WitnessReport;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'type', 'pictogram_url', 'nearest_help', 'alert_key_hash'])]
#[Hidden(['alert_key_hash'])]
class Zone extends Model
{
    protected function casts(): array
    {
        return [
            'type' => ZoneType::class,
        ];
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function helpRequests(): HasMany
    {
        return $this->hasMany(HelpRequest::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function witnessReports(): HasMany
    {
        return $this->hasMany(WitnessReport::class);
    }
}
