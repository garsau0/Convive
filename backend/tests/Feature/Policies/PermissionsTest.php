<?php

namespace Tests\Feature\Policies;

use App\Enums\HelpStatus;
use App\Enums\UserRole;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesBracelet;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;
    use UsesBracelet;

    private function teacher(): User
    {
        return User::factory()->create(['role' => UserRole::Teacher]);
    }

    private function coordinator(): User
    {
        return User::factory()->create(['role' => UserRole::Coordinator]);
    }

    public function test_a_teacher_sees_the_students_they_tutor(): void
    {
        $ana = $this->teacher();
        $student = Student::factory()->create(['tutor_id' => $ana->id]);

        $this->assertTrue($ana->can('view', $student));
    }

    public function test_a_teacher_sees_the_students_that_chose_them_as_trusted_adult(): void
    {
        $pedro = $this->teacher();
        $student = Student::factory()->create();
        $student->trustedAdults()->attach($pedro->id, ['position' => 1]);

        $this->assertTrue($pedro->can('view', $student));
    }

    public function test_a_teacher_does_not_see_other_students(): void
    {
        $this->assertFalse($this->teacher()->can('view', Student::factory()->create()));
    }

    public function test_coordination_sees_every_student(): void
    {
        $this->assertTrue($this->coordinator()->can('view', Student::factory()->create()));
    }

    public function test_any_teacher_can_go_to_an_open_help_request_but_not_to_a_closed_one(): void
    {
        $student = Student::factory()->create();
        $open = $student->helpRequests()->create(['level' => 'urgent', 'status' => HelpStatus::Sent]);
        $closed = $student->helpRequests()->create(['level' => 'urgent', 'status' => HelpStatus::Resolved]);
        $teacher = $this->teacher();

        $this->assertTrue($teacher->can('viewAny', HelpRequest::class));
        $this->assertTrue($teacher->can('respond', $open->refresh()));
        $this->assertFalse($teacher->can('respond', $closed->refresh()));
    }

    public function test_only_the_assigned_teacher_or_coordination_can_resolve_or_undo_resolution(): void
    {
        $student = Student::factory()->create();
        $assignedTeacher = $this->teacher();
        $otherTeacher = $this->teacher();
        $coordinator = $this->coordinator();
        $onTheWay = $student->helpRequests()->create([
            'level' => 'urgent',
            'status' => HelpStatus::OnTheWay,
            'responder_user_id' => $assignedTeacher->id,
        ]);
        $resolved = $student->helpRequests()->create([
            'level' => 'urgent',
            'status' => HelpStatus::Resolved,
            'responder_user_id' => $assignedTeacher->id,
        ]);

        $this->assertTrue($assignedTeacher->can('resolve', $onTheWay));
        $this->assertFalse($otherTeacher->can('resolve', $onTheWay));
        $this->assertTrue($coordinator->can('resolve', $onTheWay));
        $this->assertTrue($assignedTeacher->can('undoResolution', $resolved));
        $this->assertFalse($otherTeacher->can('undoResolution', $resolved));
        $this->assertTrue($coordinator->can('viewResolvedToday', HelpRequest::class));
        $this->assertFalse($otherTeacher->can('viewResolvedToday', HelpRequest::class));
    }

    public function test_only_coordination_reviews_witness_reports(): void
    {
        $report = WitnessReport::create(['what' => 'insults']);

        $this->assertFalse($this->teacher()->can('viewAny', WitnessReport::class));
        $this->assertFalse($this->teacher()->can('review', $report));
        $this->assertTrue($this->coordinator()->can('review', $report));
    }

    public function test_each_bracelet_has_its_own_request_limit(): void
    {
        config(['bracelet.requests_per_minute' => 3]);
        $token = $this->braceletToken();

        foreach (range(1, 3) as $request) {
            $this->withToken($token)->getJson('/api/v1/zones')->assertOk();
        }

        $this->withToken($token)->getJson('/api/v1/zones')->assertTooManyRequests();
    }
}
