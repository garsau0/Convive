<?php

namespace App\Http\Resources\Common;

use DateTimeInterface;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

abstract class ApiResource extends JsonResource
{
    protected function isoDate(?DateTimeInterface $date): ?string
    {
        return $date === null ? null : Carbon::instance($date)->setTimezone(config('app.school_timezone'))->toIso8601String();
    }
}
