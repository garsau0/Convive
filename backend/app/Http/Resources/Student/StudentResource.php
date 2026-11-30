<?php

namespace App\Http\Resources\Student;

use App\Http\Resources\User\AdultResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'group' => $this->group,
            'avatar_url' => $this->avatar_url,
            'accessibility_profile' => $this->accessibility_profile,
            'trusted_adults' => AdultResource::collection($this->trustedAdults),
        ];
    }
}
