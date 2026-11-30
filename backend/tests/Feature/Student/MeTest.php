<?php

namespace Tests\Feature\Student;

use App\Models\Student\Student;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesBracelet;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;
    use UsesBracelet;

    public function test_health_answers_without_a_token(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_me_returns_the_paired_student_with_trusted_adults_in_order(): void
    {
        $student = Student::factory()->create(['display_name' => 'Lucas']);
        $ana = User::factory()->create(['name' => 'Ana', 'role_label' => 'Tu tutora']);
        $pedro = User::factory()->create(['name' => 'Pedro']);
        $student->trustedAdults()->attach([$pedro->id => ['position' => 2], $ana->id => ['position' => 1]]);

        $this->withToken($this->braceletToken($student))->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.display_name', 'Lucas')
            ->assertJsonPath('data.trusted_adults.0.name', 'Ana')
            ->assertJsonPath('data.trusted_adults.1.name', 'Pedro')
            ->assertJsonStructure(['data' => ['id', 'display_name', 'group', 'avatar_url', 'accessibility_profile', 'trusted_adults']]);
    }

    public function test_me_needs_a_bracelet_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }
}
