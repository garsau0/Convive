<?php

namespace App\Http\Resources\ZoneAlert;

use App\Http\Resources\Common\ApiResource;
use App\Http\Resources\Zone\ZoneResource;
use Illuminate\Http\Request;

// Aviso de un botón de zona: sin ningún dato de quién lo ha pulsado
class ZoneAlertResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'zone' => new ZoneResource($this->zone),
            'presses' => $this->presses,
            'created_at' => $this->isoDate($this->triggered_at),
            'last_pressed_at' => $this->isoDate($this->last_pressed_at),
        ];
    }
}
