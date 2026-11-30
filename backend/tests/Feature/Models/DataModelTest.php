<?php

namespace Tests\Feature\Models;

use App\Enums\Emotion;
use App\Enums\ExternalSource;
use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use App\Enums\HelpStatus;
use App\Enums\IncidentStudentRole;
use App\Enums\Moment;
use App\Enums\UserRole;
use App\Enums\ZoneType;
use App\Models\CheckIn\CheckIn;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Incident\Incident;
use App\Models\LmsActivity\LmsActivity;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use App\Models\Zone\Zone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataModelTest extends TestCase
{
    use RefreshDatabase;

    private function createZone(): Zone
    {
        return Zone::create([
            'code' => 'patio-pista',
            'name' => 'Patio: pista',
            'type' => ZoneType::Playground,
        ]);
    }

    public function test_users_are_teachers_by_default(): void
    {
        $user = User::factory()->create()->refresh();

        $this->assertSame(UserRole::Teacher, $user->role);
    }

    public function test_trusted_adults_come_in_the_order_the_student_chose(): void
    {
        $student = Student::factory()->create();
        $ana = User::factory()->create(['name' => 'Ana']);
        $pedro = User::factory()->create(['name' => 'Pedro']);
        $student->trustedAdults()->attach([$pedro->id => ['position' => 2], $ana->id => ['position' => 1]]);

        $this->assertSame(['Ana', 'Pedro'], $student->trustedAdults->pluck('name')->all());
    }

    public function test_accessibility_profile_is_stored_as_json(): void
    {
        $student = Student::factory()->create()->refresh();

        $this->assertSame('pictograms_text', $student->accessibility_profile['communication_mode']);
        $this->assertSame(1.3, $student->accessibility_profile['text_scale']);
    }

    public function test_check_ins_cast_emotion_and_moment_including_bad(): void
    {
        $student = Student::factory()->create();
        $checkIn = CheckIn::create([
            'student_id' => $student->id,
            'emotion' => Emotion::Bad,
            'moment' => Moment::AfterBreak,
            'zone_id' => $this->createZone()->id,
        ])->refresh();

        $this->assertSame(Emotion::Bad, $checkIn->emotion);
        $this->assertSame(Moment::AfterBreak, $checkIn->moment);
        $this->assertSame('patio-pista', $checkIn->zone->code);
    }

    public function test_help_requests_start_as_sent_from_the_app(): void
    {
        $student = Student::factory()->create();
        $ana = User::factory()->create();
        $helpRequest = HelpRequest::create([
            'student_id' => $student->id,
            'level' => HelpLevel::Urgent,
            'target_user_id' => $ana->id,
        ])->refresh();

        $this->assertSame(HelpStatus::Sent, $helpRequest->status);
        $this->assertSame(HelpSource::App, $helpRequest->source);
        $this->assertTrue($helpRequest->targetUser->is($ana));
        $this->assertCount(1, $student->helpRequests);
    }

    public function test_incidents_link_students_with_their_role(): void
    {
        $student = Student::factory()->create();
        $incident = Incident::create([
            'reporter_user_id' => User::factory()->create()->id,
            'zone_id' => $this->createZone()->id,
            'type' => 'exclusion',
            'occurred_at' => now(),
        ]);
        $incident->students()->attach($student->id, ['role' => IncidentStudentRole::Affected->value]);

        $this->assertSame('affected', $student->incidents->first()->pivot->role);
    }

    public function test_witness_reports_have_no_column_that_identifies_who_reports(): void
    {
        $report = WitnessReport::create(['what' => 'insults'])->refresh();

        $this->assertEqualsCanonicalizing(
            ['id', 'zone_id', 'what', 'when_label', 'description', 'status', 'reviewed_by', 'created_at', 'updated_at'],
            array_keys($report->getAttributes()),
        );
    }

    public function test_external_ids_use_the_morph_alias(): void
    {
        $student = Student::factory()->create();
        $student->externalIds()->create(['source' => ExternalSource::Aules, 'external_id' => '1042']);

        $this->assertDatabaseHas('external_ids', ['entity_type' => 'student', 'external_id' => '1042']);
    }

    public function test_student_tokens_use_the_morph_alias(): void
    {
        $student = Student::factory()->create();
        $student->createToken('Pulsera de Lucas');

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_type' => 'student', 'tokenable_id' => $student->id]);
    }

    public function test_lms_activity_keeps_one_row_per_student_and_day(): void
    {
        $student = Student::factory()->create();
        LmsActivity::create(['student_id' => $student->id, 'day' => '2026-11-27', 'synced_at' => now()]);

        $this->expectException(UniqueConstraintViolationException::class);
        LmsActivity::create(['student_id' => $student->id, 'day' => '2026-11-27', 'synced_at' => now()]);
    }
}
