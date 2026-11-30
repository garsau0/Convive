<?php

namespace Tests\Feature\Device;

use App\Models\Device\Device;
use App\Models\PairingCode\PairingCode;
use App\Models\PairingCode\UseCases\PairingCodeUseCases;
use App\Models\Student\Student;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class PairDeviceTest extends TestCase
{
    use RefreshDatabase;

    private function issueCode(Student $student, bool $reusable = false): string
    {
        return app(PairingCodeUseCases::class)->issue($student, $reusable);
    }

    private function pair(string $code, string $deviceName = 'Pulsera de Lucas'): TestResponse
    {
        return $this->postJson('/api/v1/devices/pair', [
            'pairing_code' => $code,
            'device_name' => $deviceName,
        ]);
    }

    private function studentWithTrustedAdult(): Student
    {
        $student = Student::factory()->create(['display_name' => 'Lucas', 'group' => '1º B']);
        $ana = User::factory()->create(['name' => 'Ana', 'role_label' => 'Tu tutora']);
        $student->trustedAdults()->attach($ana->id, ['position' => 1]);

        return $student;
    }

    public function test_a_valid_code_pairs_the_device_and_returns_the_contract_shape(): void
    {
        $student = $this->studentWithTrustedAdult();

        $response = $this->pair($this->issueCode($student));

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'student' => [
                        'id', 'display_name', 'group', 'avatar_url',
                        'accessibility_profile' => [
                            'communication_mode', 'read_aloud', 'text_scale', 'high_contrast',
                            'reduce_motion', 'sounds', 'vibration', 'ask_who',
                        ],
                        'trusted_adults' => [['id', 'name', 'role_label', 'photo_url', 'pictogram_url']],
                    ],
                ],
            ])
            ->assertJsonPath('data.student.display_name', 'Lucas')
            ->assertJsonPath('data.student.trusted_adults.0.name', 'Ana')
            ->assertJsonMissingPath('data.student.trusted_adults.0.email');
        $this->assertDatabaseHas('devices', ['student_id' => $student->id, 'name' => 'Pulsera de Lucas']);
    }

    public function test_a_code_only_works_once(): void
    {
        $code = $this->issueCode(Student::factory()->create());

        $this->pair($code)->assertCreated();
        $this->pair($code)->assertUnprocessable()->assertJsonValidationErrors('pairing_code');
    }

    public function test_an_expired_code_is_rejected(): void
    {
        $code = $this->issueCode(Student::factory()->create());

        $this->travel(config('pairing.code_ttl_days'))->days();
        $this->travel(1)->minute();

        $this->pair($code)->assertUnprocessable()->assertJsonValidationErrors('pairing_code');
    }

    public function test_unknown_used_and_expired_codes_get_the_same_message(): void
    {
        $used = $this->issueCode(Student::factory()->create());
        $this->pair($used);

        $unknownMessage = $this->pair('000000')->json('errors.pairing_code.0');
        $usedMessage = $this->pair($used)->json('errors.pairing_code.0');

        $this->assertSame($unknownMessage, $usedMessage);
    }

    public function test_the_code_must_have_six_digits(): void
    {
        $this->pair('12345')->assertUnprocessable()->assertJsonValidationErrors('pairing_code');
        $this->pair('12345a')->assertUnprocessable()->assertJsonValidationErrors('pairing_code');
    }

    public function test_the_code_is_never_stored_in_plain_text(): void
    {
        $code = $this->issueCode(Student::factory()->create());

        $this->assertDatabaseMissing('pairing_codes', ['code_hash' => $code]);
        $this->assertNotSame($code, PairingCode::first()->code_hash);
    }

    public function test_pairing_is_limited_to_five_attempts_per_minute(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->pair('000000')->assertUnprocessable();
        }

        $this->pair('000000')->assertTooManyRequests();
    }

    public function test_a_reusable_code_works_many_times_when_the_demo_allows_it(): void
    {
        config(['pairing.allow_reusable' => true]);
        $code = $this->issueCode(Student::factory()->create(), reusable: true);

        $this->pair($code, 'Jurado 1')->assertCreated();
        $this->pair($code, 'Jurado 2')->assertCreated();
    }

    public function test_a_reusable_code_is_spent_like_any_other_when_the_demo_does_not_allow_it(): void
    {
        config(['pairing.allow_reusable' => false]);
        $code = $this->issueCode(Student::factory()->create(), reusable: true);

        $this->pair($code)->assertCreated();
        $this->pair($code)->assertUnprocessable();
    }

    public function test_unpairing_revokes_the_token_and_removes_the_device(): void
    {
        $token = $this->pair($this->issueCode(Student::factory()->create()))->json('data.token');

        $this->withToken($token)->deleteJson('/api/v1/devices/current')->assertNoContent();

        $this->assertSame(0, Device::count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->deleteJson('/api/v1/devices/current')->assertUnauthorized();
    }

    public function test_unpairing_needs_a_token(): void
    {
        $this->deleteJson('/api/v1/devices/current')->assertUnauthorized();
    }

    public function test_a_token_that_is_not_from_a_student_cannot_use_the_bracelet_api(): void
    {
        $accessToken = PersonalAccessToken::forceCreate([
            'tokenable_type' => 'user',
            'tokenable_id' => User::factory()->create()->id,
            'name' => 'intruso',
            'token' => hash('sha256', 'secreto'),
            'abilities' => ['*'],
        ]);
        $token = $accessToken->id.'|secreto';

        $this->withToken($token)->deleteJson('/api/v1/devices/current')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_a_student_token_without_the_bracelet_ability_is_rejected(): void
    {
        $token = Student::factory()->create()->createToken('otra cosa', ['other'])->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/devices/current')->assertUnauthorized();
    }

    public function test_a_teacher_session_cannot_use_the_bracelet_api(): void
    {
        $this->actingAs(User::factory()->create());

        $this->deleteJson('/api/v1/devices/current')->assertUnauthorized();
    }
}
