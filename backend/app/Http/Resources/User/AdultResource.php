<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Lo que el alumno ve de una persona adulta: sin email ni rol interno.
class AdultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role_label' => $this->role_label,
            'photo_url' => $this->photo_url,
            'pictogram_url' => $this->pictogram_url,
        ];
    }
}
