<?php

namespace App\Http\Resources\HelpRequest;

use App\Http\Resources\Common\ApiResource;
use App\Http\Resources\User\AdultResource;
use App\Http\Resources\Zone\ZoneResource;
use Illuminate\Http\Request;

class HelpRequestResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level' => $this->level,
            'status' => $this->status,
            'zone' => $this->zone ? new ZoneResource($this->zone) : null,
            'target_adult' => $this->targetUser ? new AdultResource($this->targetUser) : null,
            'responder' => $this->responder ? new AdultResource($this->responder) : null,
            'created_at' => $this->isoDate($this->created_at),
            'seen_at' => $this->isoDate($this->seen_at),
            'on_the_way_at' => $this->isoDate($this->on_the_way_at),
            'resolved_at' => $this->isoDate($this->resolved_at),
            'cancelled_at' => $this->isoDate($this->cancelled_at),
        ];
    }
}
