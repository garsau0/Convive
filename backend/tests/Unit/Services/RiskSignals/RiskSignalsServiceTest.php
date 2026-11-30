<?php

use App\Enums\AttentionLevel;
use App\Models\Student\Student;
use App\Services\RiskSignals\RiskSignalsService;
use App\Services\RiskSignals\RuleStatus;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

uses(TestCase::class);

function riskStudent(array $relations = []): Student
{
    $student = new Student;
    $student->setAttribute('id', 1);
    foreach (['checkIns', 'helpRequests', 'incidents', 'devices', 'scheduleSlots', 'lmsActivity'] as $relation) {
        $student->setRelation($relation, new Collection($relations[$relation] ?? []));
    }

    return $student;
}

function riskRow(array $attributes): object
{
    return (object) $attributes;
}

it('distinguishes missing emotional records from positive records for R1', function (): void {
    $service = app(RiskSignalsService::class);
    $at = new DateTimeImmutable('2026-11-27 12:00:00 Europe/Madrid');

    $missing = $service->evaluate(riskStudent(), $at);
    expect($missing->rules['R1']->status)->toBe(RuleStatus::Insufficient)
        ->and($missing->coverage)->toBe('partial');

    $positive = [];
    foreach (['2026-11-24', '2026-11-25', '2026-11-26'] as $date) {
        $positive[] = riskRow(['id' => count($positive) + 1, 'created_at' => "$date 12:00:00", 'moment' => 'after_break', 'emotion' => 'good']);
    }
    $result = $service->evaluate(riskStudent(['checkIns' => $positive]), $at);
    expect($result->rules['R1']->status)->toBe(RuleStatus::Inactive)
        ->and($result->rules['R1']->counts['recorded_days'])->toBe(3);
});

it('activates R1 at exactly three recorded negative days and recognizes enum-compatible sad/bad', function (): void {
    $rows = [];
    foreach (['2026-11-24', '2026-11-25', '2026-11-26'] as $index => $date) {
        $rows[] = riskRow(['id' => $index + 1, 'created_at' => "$date 12:00:00", 'moment' => 'after_break', 'emotion' => $index === 1 ? 'bad' : 'sad']);
    }
    $result = app(RiskSignalsService::class)->evaluate(riskStudent(['checkIns' => $rows]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($result->rules['R1']->status)->toBe(RuleStatus::Active)
        ->and($result->rules['R1']->counts['negative_days'])->toBe(3)
        ->and($result->level)->toBe(AttentionLevel::Watch);
});

it('does not promote an isolated urgent request without R3 recurrence', function (): void {
    $row = riskRow(['id' => 9, 'created_at' => '2026-11-27 10:00:00', 'status' => 'resolved', 'level' => 'urgent']);
    $result = app(RiskSignalsService::class)->evaluate(riskStudent(['helpRequests' => [$row]]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($result->rules['R3']->status)->toBe(RuleStatus::Inactive)
        ->and($result->level)->toBe(AttentionLevel::None);
});

it('excludes cancelled requests and makes urgent recurrence priority', function (): void {
    $requests = [
        riskRow(['id' => 1, 'created_at' => '2026-11-25 10:00:00', 'status' => 'cancelled', 'level' => 'urgent']),
        riskRow(['id' => 2, 'created_at' => '2026-11-26 10:00:00', 'status' => 'resolved', 'level' => 'urgent']),
        riskRow(['id' => 3, 'created_at' => '2026-11-27 10:00:00', 'status' => 'sent', 'level' => 'uncomfortable']),
    ];
    $result = app(RiskSignalsService::class)->evaluate(riskStudent(['helpRequests' => $requests]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($result->rules['R3']->status)->toBe(RuleStatus::Active)
        ->and($result->rules['R3']->counts['requests'])->toBe(2)
        ->and($result->level)->toBe(AttentionLevel::Priority);
});

it('requires explicit linked incidents, and never uses witness text', function (): void {
    $incidents = [
        riskRow(['id' => 1, 'occurred_at' => '2026-11-20 10:00:00']),
        riskRow(['id' => 2, 'occurred_at' => '2026-11-26 10:00:00']),
    ];
    $result = app(RiskSignalsService::class)->evaluate(riskStudent(['incidents' => $incidents]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($result->rules['R4']->status)->toBe(RuleStatus::Active)
        ->and($result->rules['R4']->evidence)->toBe([1, 2]);
});

it('does not apply R5 without a device and marks new device history insufficient', function (): void {
    $service = app(RiskSignalsService::class);
    $at = new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid');
    expect($service->evaluate(riskStudent(), $at)->rules['R5']->status)->toBe(RuleStatus::NotApplicable);
    $newDevice = riskRow(['id' => 3, 'created_at' => '2026-11-26 12:00:00']);
    expect($service->evaluate(riskStudent(['devices' => [$newDevice]]), $at)->rules['R5']->status)->toBe(RuleStatus::Insufficient);
});

it('does not raise attention from academic rules alone', function (): void {
    $snapshots = [];
    foreach (range(0, 10) as $i) {
        $snapshots[] = riskRow([
            'id' => $i + 1, 'day' => sprintf('2026-10-%02d', $i + 1), 'last_access_at' => '2026-10-01 09:00:00',
            'assignments_due' => 10 + $i, 'assignments_submitted' => 10 + $i, 'grade_percent' => 90,
        ]);
    }
    foreach (range(1, 7) as $i) {
        $snapshots[] = riskRow([
            'id' => 20 + $i, 'day' => sprintf('2026-11-%02d', $i), 'last_access_at' => null,
            'assignments_due' => 20 + $i, 'assignments_submitted' => 12, 'grade_percent' => 60,
        ]);
    }
    $result = app(RiskSignalsService::class)->evaluate(riskStudent(['lmsActivity' => $snapshots]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($result->rules['R7']->academic)->toBeTrue()
        ->and($result->rules['R8']->academic)->toBeTrue()
        ->and($result->level)->toBe(AttentionLevel::None);
});

it('uses inclusive time windows and excludes records before their boundary', function (): void {
    $requests = [
        riskRow(['id' => 1, 'created_at' => '2026-11-21 00:00:00+01:00', 'status' => 'resolved', 'level' => 'scared']),
        riskRow(['id' => 2, 'created_at' => '2026-11-20 23:59:59+01:00', 'status' => 'resolved', 'level' => 'scared']),
    ];
    $result = app(RiskSignalsService::class)->evaluate(riskStudent(['helpRequests' => $requests]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($result->rules['R3']->counts['requests'])->toBe(1)
        ->and($result->rules['R3']->status)->toBe(RuleStatus::Inactive);
});

it('activates R6 only when dont_know repeats in one moment', function (): void {
    $rows = [];
    foreach (['2026-11-17', '2026-11-20', '2026-11-24'] as $index => $date) {
        $rows[] = riskRow(['id' => $index + 1, 'created_at' => "$date 10:00:00", 'emotion' => 'dont_know', 'moment' => 'after_break']);
    }
    $active = app(RiskSignalsService::class)->evaluate(riskStudent(['checkIns' => $rows]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($active->rules['R6']->status)->toBe(RuleStatus::Active)
        ->and($active->rules['R6']->counts['same_moment'])->toBe(3);

    $rows[2] = riskRow(['id' => 3, 'created_at' => '2026-11-24 10:00:00', 'emotion' => 'dont_know', 'moment' => 'arrival']);
    $inactive = app(RiskSignalsService::class)->evaluate(riskStudent(['checkIns' => $rows]), new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect($inactive->rules['R6']->status)->toBe(RuleStatus::Inactive);
});

it('evaluates a batch using the same reference time and returns keyed results', function (): void {
    $students = new Collection([riskStudent(), riskStudent()]);
    $students[1]->setAttribute('id', 2);
    $results = app(RiskSignalsService::class)->evaluateMany($students, new DateTimeImmutable('2026-11-27 12:00 Europe/Madrid'));
    expect(array_keys($results))->toBe([1, 2])
        ->and($results[1]->evaluatedAt)->toBe($results[2]->evaluatedAt);
});
