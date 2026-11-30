<?php

namespace Database\Seeders;

use App\Models\Student\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SchoolContextDemoSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::query()->whereIn('display_name', array_values(DemoFixtures::STUDENTS))->get()->keyBy('display_name');
        foreach (DemoFixtures::STUDENTS as $key => $name) {
            $student = $students->get($name);
            if (! $student instanceof Student) {
                continue;
            }

            $this->createCoverage($student, $key);
            $this->createAttendance($student, $key);
            $this->createWarnings($student, $key);
        }
    }

    private function createCoverage(Student $student, string $key): void
    {
        foreach (['attendance', 'warnings'] as $type) {
            $status = match (true) {
                $type === 'warnings' && in_array($key, ['hugo', 'dani'], true) => 'unavailable',
                in_array($key, ['hugo', 'dani', 'vega'], true) => 'partial',
                default => 'available',
            };
            $start = $key === 'vega' ? DemoFixtures::day(4) : DemoFixtures::day(44);
            DB::table('school_context_coverages')->insertOrIgnore([
                'fixture_key' => "school-context-v2:coverage:{$key}:{$type}:".DemoFixtures::today()->toDateString(),
                'student_id' => $student->id,
                'data_type' => $type,
                'starts_on' => $start->toDateString(),
                'ends_on' => DemoFixtures::day(0)->toDateString(),
                'status' => $status,
                'source' => 'synthetic',
                'created_at' => DemoFixtures::day(0)->setTime(14, 45)->utc(),
                'updated_at' => DemoFixtures::day(0)->setTime(14, 45)->utc(),
            ]);
        }
    }

    private function createAttendance(Student $student, string $key): void
    {
        $index = array_search($key, array_keys(DemoFixtures::STUDENTS), true);
        $justifications = ['justified', 'unjustified', 'unknown'];
        foreach (DemoFixtures::absenceDays($key) as $sequence => $daysAgo) {
            $this->attendanceRow($student, $key, $daysAgo, 'absence', $justifications[($index + $sequence) % 3], '09:00');
        }
        foreach (DemoFixtures::lateDays($key) as $daysAgo) {
            $this->attendanceRow($student, $key, $daysAgo, 'late_arrival', null, '08:24');
        }
    }

    private function attendanceRow(Student $student, string $key, int $daysAgo, string $type, ?string $justification, string $time): void
    {
        $occurredAt = DemoFixtures::day($daysAgo)->setTimeFromTimeString($time)->utc();
        DB::table('attendance_records')->insertOrIgnore([
            'fixture_key' => "school-context-v2:attendance:{$key}:{$type}:".$occurredAt->toDateString(),
            'student_id' => $student->id,
            'occurred_at' => $occurredAt,
            'type' => $type,
            'justification' => $justification,
            'source' => 'synthetic',
            'created_at' => $occurredAt,
            'updated_at' => $occurredAt,
        ]);
    }

    private function createWarnings(Student $student, string $key): void
    {
        if (in_array($key, ['hugo', 'dani'], true)) {
            return;
        }
        $index = array_search($key, array_keys(DemoFixtures::STUDENTS), true);
        $stories = [
            ['respect', 'Se recordó pedir la palabra y escuchar las intervenciones.'],
            ['coexistence', 'Se practicó respetar los turnos de una actividad compartida.'],
            ['care', 'Se recordó guardar con cuidado el material compartido.'],
        ];
        $days = in_array($key, ['carla', 'vega'], true) ? [0, 1] : [16, 19];
        foreach ($days as $sequence => $daysAgo) {
            [$category, $description] = $stories[($index + $sequence) % count($stories)];
            $occurredAt = DemoFixtures::day($daysAgo)->setTime(12, 30)->utc();
            DB::table('behavior_warnings')->insertOrIgnore([
                'fixture_key' => "school-context-v2:warning:{$key}:{$sequence}:".$occurredAt->toDateString(),
                'student_id' => $student->id,
                'occurred_at' => $occurredAt,
                'category' => $category,
                'description' => $description,
                'source' => 'synthetic',
                'created_at' => $occurredAt,
                'updated_at' => $occurredAt,
            ]);
        }
    }
}
