<?php

namespace Tests\Feature\SchoolContext;

use App\Models\AttendanceRecord\AttendanceRecord;
use App\Models\BehaviorWarning\BehaviorWarning;
use App\Models\Student\Student;
use App\Services\SchoolContext\SchoolContextReadService;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SchoolContextDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchoolContextReadServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_models_reference_the_student_and_store_controlled_values(): void
    {
        $student = Student::factory()->create();
        $attendance = AttendanceRecord::query()->create([
            'student_id' => $student->id,
            'occurred_at' => '2026-11-26 08:30:00',
            'type' => 'absence',
            'justification' => 'unknown',
            'source' => 'manual',
        ]);
        $warning = BehaviorWarning::query()->create([
            'student_id' => $student->id,
            'occurred_at' => '2026-11-26 12:00:00',
            'category' => 'care',
            'description' => 'Se recordó cuidar el material compartido.',
            'source' => 'manual',
        ]);

        $this->assertSame($student->id, $attendance->student->id);
        $this->assertSame($student->id, $warning->student->id);
        $this->assertInstanceOf(CarbonImmutable::class, $attendance->occurred_at->toImmutable());
    }

    public function test_summary_and_history_keep_student_scope_and_include_local_date_boundaries(): void
    {
        $student = Student::factory()->create();
        $otherStudent = Student::factory()->create();
        DB::table('attendance_records')->insert([
            $this->attendanceRow($student, '2026-11-27 00:30:00', 'absence', 'justified'),
            $this->attendanceRow($student, '2026-11-28 22:30:00', 'late_arrival', null),
            $this->attendanceRow($otherStudent, '2026-11-27 12:00:00', 'absence', 'unjustified'),
        ]);
        $this->addCoverage($student, 'attendance', '2026-11-27', '2026-11-28', 'partial');
        $this->addCoverage($student, 'warnings', '2026-11-27', '2026-11-28', 'partial');

        $service = app(SchoolContextReadService::class);
        $from = CarbonImmutable::parse('2026-11-27', 'Europe/Madrid');
        $to = CarbonImmutable::parse('2026-11-28', 'Europe/Madrid');
        $summary = $service->summaryForStudent($student, $from, $to);
        $history = $service->historyForStudent($student, $from, $to);

        $this->assertSame('partial', $summary['availability']);
        $this->assertSame(1, $summary['counts']['absences']);
        $this->assertSame(1, $summary['counts']['late_arrivals']);
        $this->assertCount(2, $history['attendance']);
        $this->assertSame('late_arrival', $history['attendance'][1]['type']);
        $this->assertSame('2026-11-27', $history['attendance'][0]['date']->toDateString());
        $this->assertSame('unavailable', $service->summaryForStudent(
            $otherStudent,
            $from,
            $to,
        )['availability']);
    }

    public function test_no_events_without_coverage_are_unavailable_not_confirmed_zero(): void
    {
        $student = Student::factory()->create();
        $result = app(SchoolContextReadService::class)->summaryForStudent(
            $student,
            CarbonImmutable::parse('2026-11-20', 'Europe/Madrid'),
            CarbonImmutable::parse('2026-11-28', 'Europe/Madrid'),
        );

        $this->assertSame('unavailable', $result['availability']);
        $this->assertSame(0, $result['counts']['absences']);
        $this->assertSame([], $result['coverage']);
    }

    public function test_aggregate_counts_events_by_group_date_and_warning_category(): void
    {
        $student = Student::factory()->create(['group' => '1º B']);
        DB::table('attendance_records')->insert([
            $this->attendanceRow($student, '2026-11-27 09:00:00', 'absence', 'unjustified'),
            $this->attendanceRow($student, '2026-11-27 08:20:00', 'late_arrival', null),
        ]);
        DB::table('behavior_warnings')->insert([
            'student_id' => $student->id,
            'occurred_at' => '2026-11-27 12:00:00',
            'category' => 'respect',
            'description' => 'Se practicó pedir la palabra.',
            'source' => 'synthetic',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->addCoverage($student, 'attendance', '2026-11-27', '2026-11-27', 'available');
        $this->addCoverage($student, 'warnings', '2026-11-27', '2026-11-27', 'available');

        $result = app(SchoolContextReadService::class)->aggregate(
            [$student],
            CarbonImmutable::parse('2026-11-27', 'Europe/Madrid'),
            CarbonImmutable::parse('2026-11-27', 'Europe/Madrid'),
        );

        $this->assertSame(1, $result['totals']['absences']);
        $this->assertSame(1, $result['totals']['late_arrivals']);
        $this->assertSame(1, $result['totals']['warnings']);
        $this->assertSame(1, $result['by_group']['1º B']['unexcused']);
        $this->assertSame(['date', 'label', 'absences', 'late_arrivals', 'warnings'], array_keys($result['by_period'][0]));
        $this->assertSame(1, $result['by_category']['respect']);
    }

    public function test_demo_fixtures_are_idempotent_and_do_not_overwrite_manual_rows(): void
    {
        $this->seed(DemoSeeder::class);
        $student = Student::query()->where('display_name', 'Lucas')->firstOrFail();
        $this->seed(SchoolContextDemoSeeder::class);
        DB::table('attendance_records')->insert($this->attendanceRow(
            $student,
            '2026-11-27 08:00:00',
            'absence',
            'unknown',
            'manual',
        ));
        $counts = [
            DB::table('attendance_records')->count(),
            DB::table('behavior_warnings')->count(),
            DB::table('school_context_coverages')->count(),
        ];
        $this->seed(SchoolContextDemoSeeder::class);

        $this->assertSame($counts, [
            DB::table('attendance_records')->count(),
            DB::table('behavior_warnings')->count(),
            DB::table('school_context_coverages')->count(),
        ]);
        $this->assertSame(1, DB::table('attendance_records')->where('source', 'manual')->count());
        $this->assertSame(16, Student::count());
    }

    public function test_database_rejects_unknown_controlled_types(): void
    {
        $student = Student::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('attendance_records')->insert($this->attendanceRow($student, '2026-11-27 08:00:00', 'present', null));
    }

    private function attendanceRow(
        Student $student,
        string $occurredAt,
        string $type,
        ?string $justification,
        string $source = 'synthetic',
        ?string $fixtureKey = null,
    ): array {
        return [
            'student_id' => $student->id,
            'occurred_at' => $occurredAt,
            'type' => $type,
            'justification' => $justification,
            'source' => $source,
            'fixture_key' => $fixtureKey,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function addCoverage(Student $student, string $type, string $from, string $to, string $status): void
    {
        DB::table('school_context_coverages')->insert([
            'student_id' => $student->id,
            'data_type' => $type,
            'starts_on' => $from,
            'ends_on' => $to,
            'status' => $status,
            'source' => 'synthetic',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
