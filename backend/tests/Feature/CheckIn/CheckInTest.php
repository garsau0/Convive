<?php

namespace Tests\Feature\CheckIn;

use App\Enums\ZoneType;
use App\Models\CheckIn\CheckIn;
use App\Models\Student\Student;
use App\Models\Zone\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\UsesBracelet;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;
    use UsesBracelet;

    public function test_a_check_in_is_saved_for_the_paired_student_in_the_contract_shape(): void
    {
        Zone::create(['code' => 'patio-pista', 'name' => 'Patio: pista', 'type' => ZoneType::Playground]);
        $student = Student::factory()->create();

        $response = $this->withToken($this->braceletToken($student))->postJson('/api/v1/check-ins', [
            'emotion' => 'bad',
            'moment' => 'after_break',
            'zone_code' => 'patio-pista',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'emotion', 'moment', 'zone_code', 'created_at']])
            ->assertJsonPath('data.emotion', 'bad')
            ->assertJsonPath('data.moment', 'after_break')
            ->assertJsonPath('data.zone_code', 'patio-pista');
        $this->assertSame(1, $student->checkIns()->count());
    }

    public function test_the_date_comes_in_madrid_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:35:10', 'UTC'));

        $response = $this->withToken($this->braceletToken())->postJson('/api/v1/check-ins', [
            'emotion' => 'good',
            'moment' => 'arrival',
        ]);

        $response->assertCreated()->assertJsonPath('data.created_at', '2026-11-30T11:35:10+01:00');
    }

    public function test_the_zone_is_optional(): void
    {
        $this->withToken($this->braceletToken())->postJson('/api/v1/check-ins', [
            'emotion' => 'good',
            'moment' => 'arrival',
        ])->assertCreated()->assertJsonPath('data.zone_code', null);
    }

    public function test_unknown_values_are_rejected(): void
    {
        $this->withToken($this->braceletToken())->postJson('/api/v1/check-ins', [
            'emotion' => 'happy',
            'moment' => 'lunch',
            'zone_code' => 'no-existe',
        ])->assertUnprocessable()->assertJsonValidationErrors(['emotion', 'moment', 'zone_code']);
    }

    public function test_the_same_emotion_within_two_minutes_is_not_saved_twice(): void
    {
        $token = $this->braceletToken();
        $first = $this->withToken($token)->postJson('/api/v1/check-ins', ['emotion' => 'bad', 'moment' => 'other'])->json('data.id');
        $this->travel(60)->seconds();

        $this->withToken($token)->postJson('/api/v1/check-ins', ['emotion' => 'bad', 'moment' => 'other'])
            ->assertCreated()
            ->assertJsonPath('data.id', $first);
        $this->assertSame(1, CheckIn::count());
    }

    public function test_a_different_emotion_is_saved_even_right_away(): void
    {
        $token = $this->braceletToken();
        $this->withToken($token)->postJson('/api/v1/check-ins', ['emotion' => 'good', 'moment' => 'other']);

        $this->withToken($token)->postJson('/api/v1/check-ins', ['emotion' => 'bad', 'moment' => 'other'])->assertCreated();
        $this->assertSame(2, CheckIn::count());
    }

    public function test_no_more_than_five_check_ins_in_ten_minutes(): void
    {
        $token = $this->braceletToken();

        foreach (['good', 'okay', 'bad', 'good', 'okay', 'bad'] as $emotion) {
            $this->withToken($token)->postJson('/api/v1/check-ins', ['emotion' => $emotion, 'moment' => 'other'])->assertCreated();
        }

        $this->assertSame(5, CheckIn::count());
        $this->travel(11)->minutes();
        $this->withToken($token)->postJson('/api/v1/check-ins', ['emotion' => 'good', 'moment' => 'other']);
        $this->assertSame(6, CheckIn::count());
    }

    public function test_check_ins_need_a_bracelet_token(): void
    {
        $this->postJson('/api/v1/check-ins', ['emotion' => 'good', 'moment' => 'arrival'])->assertUnauthorized();
    }
}
