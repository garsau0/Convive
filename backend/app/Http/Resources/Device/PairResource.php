<?php

namespace App\Http\Resources\Device;

use App\Http\Resources\Student\StudentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Recibe lo que devuelve PairingCodeUseCases::pair(): el token en claro y el alumno
class PairResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->resource['token'],
            'student' => new StudentResource($this->resource['student']),
        ];
    }
}
