<?php

namespace App\Models\ExternalId;

use App\Enums\ExternalSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['source', 'external_id', 'entity_type', 'entity_id'])]
class ExternalId extends Model
{
    protected function casts(): array
    {
        return [
            'source' => ExternalSource::class,
        ];
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }
}
