<?php

namespace Database\Factories\Student;

use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'display_name' => fake()->firstName(),
            'group' => fake()->randomElement(['1º A', '1º B', '2º A', '2º B']),
            'tutor_id' => null,
            'accessibility_profile' => [
                'communication_mode' => 'pictograms_text',
                'read_aloud' => true,
                'text_scale' => 1.3,
                'high_contrast' => false,
                'reduce_motion' => true,
                'sounds' => false,
                'vibration' => true,
                'ask_who' => false,
            ],
            'avatar_url' => null,
        ];
    }
}
