<?php

namespace Tests\Feature\HelpRequest;

use App\Enums\HelpStatus;
use App\Enums\ScheduleKind;
use App\Enums\ZoneType;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\Zone\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\UsesBracelet;
use Tests\TestCase;

class HelpRequestTest extends TestCase
{
    use RefreshDatabase;
    use UsesBracelet;

    private Student $student;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = Student::factory()->create();
        $this->token = $this->braceletToken($this->student);
    }

    private function askForHelp(array $payload): TestResponse
    {
        return $this->withToken($this->token)->postJson('/api/v1/help-requests', $payload);
    }

    private function createZone(string $code): Zone
    {
        return Zone::create(['code' => $code, 'name' => $code, 'type' => ZoneType::Playground]);
    }

    public function test_asking_for_help_creates_a_sent_request_in_the_contract_shape(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $this->student->trustedAdults()->attach($ana->id, ['position' => 1]);
        $this->createZone('patio-pista');

        $response = $this->askForHelp(['level' => 'urgent', 'zone_code' => 'patio-pista', 'target_adult_id' => $ana->id, 'source' => 'button']);

        $response->assertCreated()
            ->assertJsonStructure(['data' => [
                'id', 'level', 'status', 'zone', 'target_adult', 'responder',
                'created_at', 'seen_at', 'on_the_way_at', 'resolved_at', 'cancelled_at',
            ]])
            ->assertJsonPath('data.status', 'sent')
            ->assertJsonPath('data.level', 'urgent')
            ->assertJsonPath('data.zone.code', 'patio-pista')
            ->assertJsonPath('data.target_adult.name', 'Ana')
            ->assertJsonPath('data.responder', null);
        $this->assertSame('button', HelpRequest::first()->source->value);
    }

    public function test_pressing_again_returns_the_open_request_and_raises_the_level(): void
    {
        $first = $this->askForHelp(['level' => 'uncomfortable'])->assertCreated()->json('data.id');

        $this->askForHelp(['level' => 'urgent'])
            ->assertOk()
            ->assertJsonPath('data.id', $first)
            ->assertJsonPath('data.level', 'urgent');

        $this->askForHelp(['level' => 'scared'])->assertOk()->assertJsonPath('data.level', 'urgent');
        $this->assertSame(1, HelpRequest::count());
    }

    public function test_pressing_again_with_a_zone_updates_where_the_student_is(): void
    {
        $this->createZone('pasillo-1');
        $this->askForHelp(['level' => 'scared']);

        $this->askForHelp(['level' => 'scared', 'zone_code' => 'pasillo-1'])->assertOk()->assertJsonPath('data.zone.code', 'pasillo-1');
    }

    public function test_without_a_zone_the_server_uses_the_schedule(): void
    {
        $patio = $this->createZone('patio-pista');
        // Lunes 30-11-2026 a las 11:10 en Madrid (10:10 UTC), en pleno recreo
        $this->travelTo(Carbon::parse('2026-11-30 10:10:00', 'UTC'));
        $this->student->scheduleSlots()->create([
            'weekday' => 1, 'starts_at' => '11:00', 'ends_at' => '11:30',
            'kind' => ScheduleKind::Recess, 'title' => 'Recreo', 'zone_id' => $patio->id,
        ]);

        $this->askForHelp(['level' => 'scared'])->assertCreated()->assertJsonPath('data.zone.code', 'patio-pista');
    }

    public function test_the_target_must_be_one_of_the_students_trusted_adults(): void
    {
        $stranger = User::factory()->create();

        $this->askForHelp(['level' => 'scared', 'target_adult_id' => $stranger->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target_adult_id');
    }

    public function test_the_level_is_required_and_must_exist(): void
    {
        $this->askForHelp([])->assertUnprocessable()->assertJsonValidationErrors('level');
        $this->askForHelp(['level' => 'panic'])->assertUnprocessable()->assertJsonValidationErrors('level');
    }

    public function test_active_returns_the_open_request_or_null(): void
    {
        $this->withToken($this->token)->getJson('/api/v1/help-requests/active')->assertOk()->assertExactJson(['data' => null]);

        $id = $this->askForHelp(['level' => 'scared'])->json('data.id');

        $this->withToken($this->token)->getJson('/api/v1/help-requests/active')->assertOk()->assertJsonPath('data.id', $id);
    }

    public function test_the_status_shows_who_is_coming(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $id = $this->askForHelp(['level' => 'scared'])->json('data.id');
        HelpRequest::find($id)->update(['status' => HelpStatus::OnTheWay, 'responder_user_id' => $ana->id, 'on_the_way_at' => now()]);

        $this->withToken($this->token)->getJson("/api/v1/help-requests/{$id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'on_the_way')
            ->assertJsonPath('data.responder.name', 'Ana');
    }

    public function test_a_student_cannot_see_or_cancel_another_students_request(): void
    {
        $otherToken = $this->braceletToken();
        $id = $this->askForHelp(['level' => 'scared'])->json('data.id');
        // Laravel recuerda el usuario de la petición anterior dentro del mismo test
        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)->getJson("/api/v1/help-requests/{$id}")->assertNotFound();
        $this->withToken($otherToken)->postJson("/api/v1/help-requests/{$id}/cancel")->assertNotFound();
        $this->assertSame(HelpStatus::Sent, HelpRequest::find($id)->status);
    }

    public function test_cancelling_closes_the_request_and_lets_the_student_ask_again(): void
    {
        $id = $this->askForHelp(['level' => 'scared'])->json('data.id');

        $this->withToken($this->token)->postJson("/api/v1/help-requests/{$id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->assertNotNull(HelpRequest::find($id)->cancelled_at);

        $this->askForHelp(['level' => 'scared'])->assertCreated();
    }

    public function test_a_closed_request_cannot_be_cancelled(): void
    {
        $id = $this->askForHelp(['level' => 'scared'])->json('data.id');
        HelpRequest::find($id)->update(['status' => HelpStatus::Resolved, 'resolved_at' => now()]);

        $this->withToken($this->token)->postJson("/api/v1/help-requests/{$id}/cancel")->assertConflict();
    }

    public function test_help_requests_need_a_bracelet_token(): void
    {
        $this->postJson('/api/v1/help-requests', ['level' => 'urgent'])->assertUnauthorized();
    }
}
