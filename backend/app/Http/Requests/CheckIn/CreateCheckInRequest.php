<?php

namespace App\Http\Requests\CheckIn;

use App\Enums\Emotion;
use App\Enums\Moment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCheckInRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'emotion' => ['required', Rule::enum(Emotion::class)],
            'moment' => ['required', Rule::enum(Moment::class)],
            'zone_code' => ['nullable', 'string', 'exists:zones,code'],
        ];
    }
}
