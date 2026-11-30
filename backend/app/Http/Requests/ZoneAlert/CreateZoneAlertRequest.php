<?php

namespace App\Http\Requests\ZoneAlert;

use Illuminate\Foundation\Http\FormRequest;

class CreateZoneAlertRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'zone_code' => ['required', 'string', 'regex:/^[a-z0-9-]+$/'],
        ];
    }
}
