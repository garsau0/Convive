<?php

namespace App\Http\Requests\HelpRequest;

use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateHelpRequestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'level' => ['required', Rule::enum(HelpLevel::class)],
            'zone_code' => ['nullable', 'string', 'exists:zones,code'],
            // Solo a una de sus personas de confianza; null es "a cualquier profe"
            'target_adult_id' => [
                'nullable',
                'integer',
                Rule::exists('trusted_adults', 'user_id')->where('student_id', $this->user()->id),
            ],
            'source' => ['sometimes', Rule::enum(HelpSource::class)],
        ];
    }
}
