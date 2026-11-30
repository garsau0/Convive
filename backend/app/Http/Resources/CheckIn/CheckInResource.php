<?php

namespace App\Http\Resources\CheckIn;

use App\Http\Resources\Common\ApiResource;
use Illuminate\Http\Request;

class CheckInResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'emotion' => $this->emotion,
            'moment' => $this->moment,
            'zone_code' => $this->zone?->code,
            'created_at' => $this->isoDate($this->created_at),
        ];
    }
}
