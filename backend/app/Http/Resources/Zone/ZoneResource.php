<?php

namespace App\Http\Resources\Zone;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ZoneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'pictogram_url' => $this->pictogram_url,
            'nearest_help' => $this->nearest_help,
        ];
    }
}
