<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;

class PairDeviceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'pairing_code' => ['required', 'string', 'regex:/^[0-9]{6}$/'],
            'device_name' => ['required', 'string', 'max:100'],
        ];
    }
}
