<?php

namespace App\Services\SchoolContext;

use App\Models\Student\Student;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SchoolContextReadService
{
    private const COUNT_KEYS = ['absences', 'late_arrivals', 'excused', 'unexcused', 'unknown_justification', 'warnings'];

    private const DATA_TYPES = ['attendance', 'warnings'];

    /**
     * @return array{
     *   availability:string,synthetic:bool,coverage:list<array{from:string,to:string,status:string,description:string}>,
     *   counts:array<string,int>,by_category:array<string,int>,period:array{from:string,to:string}
     * }
     */
    public function summaryForStudent(Student $student, CarbonInterface $from, CarbonInterface $to): array
    {
        $bounds = $this->bounds($from, $to);
        $attendance = $this->attendanceFor([$student->getKey()], $bounds['start'], $bounds['end']);
        $warnings = $this->warningsFor([$student->getKey()], $bounds['start'], $bounds['end']);
        $coverage = $this->coverageFor([$student->getKey()], $bounds['from'], $bounds['to']);
        $counts = $this->emptyCounts();
        $byCategory = [];

        foreach ($attendance as $record) {
            if ($record->type === 'absence') {
                $counts['absences']++;
                $key = match ($record->justification) {
                    'justified' => 'excused',
                    'unjustified' => 'unexcused',
                    default => 'unknown_justification',
                };
                $counts[$key]++;
            } elseif ($record->type === 'late_arrival') {
                $counts['late_arrivals']++;
            }
        }

        foreach ($warnings as $warning) {
            $counts['warnings']++;
            $byCategory[$warning->category] = ($byCategory[$warning->category] ?? 0) + 1;
        }

        return [
            'availability' => $this->availability($coverage, [(int) $student->getKey()], $bounds['from'], $bounds['to']),
            'synthetic' => $this->isSynthetic($attendance, $warnings, $coverage),
            'coverage' => $this->coverageDescriptions($coverage),
            'counts' => $counts,
            'by_category' => $byCategory,
            'period' => $this->period($bounds['from'], $bounds['to']),
        ];
    }

    /**
     * @return array{
     *   availability:string,synthetic:bool,coverage:list<array{from:string,to:string,status:string,description:string}>,attendance:list<array{id:int,date:CarbonImmutable,type:string,justification:?string,source:string}>,
     *   warnings:list<array{id:int,date:CarbonImmutable,category:string,description:string,source:string}>,period:array{from:string,to:string}
     * }
     */
    public function historyForStudent(Student $student, CarbonInterface $from, CarbonInterface $to): array
    {
        $bounds = $this->bounds($from, $to);
        $attendance = $this->attendanceFor([$student->getKey()], $bounds['start'], $bounds['end']);
        $warnings = $this->warningsFor([$student->getKey()], $bounds['start'], $bounds['end']);
        $coverage = $this->coverageFor([$student->getKey()], $bounds['from'], $bounds['to']);

        return [
            'availability' => $this->availability($coverage, [(int) $student->getKey()], $bounds['from'], $bounds['to']),
            'synthetic' => $this->isSynthetic($attendance, $warnings, $coverage),
            'coverage' => $this->coverageDescriptions($coverage),
            'attendance' => $attendance->map(fn ($record): array => [
                'id' => $record->id,
                'date' => CarbonImmutable::parse($record->occurred_at)->setTimezone(config('app.school_timezone')),
                'type' => $record->type,
                'justification' => $record->justification,
                'source' => $record->source,
            ])->all(),
            'warnings' => $warnings->map(fn ($warning): array => [
                'id' => $warning->id,
                'date' => CarbonImmutable::parse($warning->occurred_at)->setTimezone(config('app.school_timezone')),
                'category' => $warning->category,
                'description' => $warning->description,
                'source' => $warning->source,
            ])->all(),
            'period' => $this->period($bounds['from'], $bounds['to']),
        ];
    }

    /**
     * @param  iterable<Student>  $authorizedStudents
     * @return array{
     *   availability:string,synthetic:bool,coverage:list<array{from:string,to:string,status:string,description:string}>,totals:array<string,int>,
     *   by_group:array<string,array<string,int>>,by_period:list<array{date:string,label:string,absences:int,late_arrivals:int,warnings:int}>,
     *   by_category:array<string,int>,period:array{from:string,to:string}
     * }
     */
    public function aggregate(iterable $authorizedStudents, CarbonInterface $from, CarbonInterface $to): array
    {
        $bounds = $this->bounds($from, $to);
        $students = collect($authorizedStudents)->values();
        if ($students->contains(fn ($student): bool => ! $student instanceof Student)) {
            throw new InvalidArgumentException('La agregación requiere estudiantes autorizados.');
        }
        $ids = $students->map(fn (Student $student): int => (int) $student->getKey())->all();
        $groups = $students->mapWithKeys(fn (Student $student): array => [$student->getKey() => $student->group]);
        $attendance = $this->attendanceFor($ids, $bounds['start'], $bounds['end']);
        $warnings = $this->warningsFor($ids, $bounds['start'], $bounds['end']);
        $coverage = $this->coverageFor($ids, $bounds['from'], $bounds['to']);
        $totals = $this->emptyCounts();
        $byGroup = [];
        $byPeriod = [];
        $byCategory = [];

        foreach ($attendance as $record) {
            $key = $record->type === 'absence' ? 'absences' : 'late_arrivals';
            $totals[$key]++;
            $this->increment($byGroup, $groups[$record->student_id], $key);
            if ($record->type === 'absence') {
                $justificationKey = match ($record->justification) {
                    'justified' => 'excused',
                    'unjustified' => 'unexcused',
                    default => 'unknown_justification',
                };
                $totals[$justificationKey]++;
                $this->increment($byGroup, $groups[$record->student_id], $justificationKey);
            }
            $this->increment($byPeriod, $this->localDate($record->occurred_at), $key);
        }

        foreach ($warnings as $warning) {
            $totals['warnings']++;
            $this->increment($byGroup, $groups[$warning->student_id], 'warnings');
            $this->increment($byPeriod, $this->localDate($warning->occurred_at), 'warnings');
            $byCategory[$warning->category] = ($byCategory[$warning->category] ?? 0) + 1;
        }

        return [
            'availability' => $this->availability($coverage, $ids, $bounds['from'], $bounds['to']),
            'synthetic' => $this->isSynthetic($attendance, $warnings, $coverage),
            'coverage' => $this->coverageDescriptions($coverage),
            'totals' => $totals,
            'by_group' => $byGroup,
            'by_period' => $this->periodRows($byPeriod),
            'by_category' => $byCategory,
            'period' => $this->period($bounds['from'], $bounds['to']),
        ];
    }

    /**
     * @return array{from:CarbonImmutable,to:CarbonImmutable,start:CarbonImmutable,end:CarbonImmutable}
     */
    private function bounds(CarbonInterface $from, CarbonInterface $to): array
    {
        $timezone = config('app.school_timezone');
        $localFrom = CarbonImmutable::instance($from)->setTimezone($timezone)->startOfDay();
        $localTo = CarbonImmutable::instance($to)->setTimezone($timezone)->startOfDay();
        if ($localFrom->gt($localTo)) {
            throw new InvalidArgumentException('La fecha inicial debe ser anterior o igual a la final.');
        }

        return [
            'from' => $localFrom,
            'to' => $localTo,
            'start' => $localFrom->utc(),
            'end' => $localTo->addDay()->utc(),
        ];
    }

    private function attendanceFor(array $studentIds, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        if ($studentIds === []) {
            return collect();
        }

        return DB::table('attendance_records')
            ->whereIn('student_id', $studentIds)
            ->where('occurred_at', '>=', $start)
            ->where('occurred_at', '<', $end)
            ->orderBy('occurred_at')
            ->get();
    }

    private function warningsFor(array $studentIds, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        if ($studentIds === []) {
            return collect();
        }

        return DB::table('behavior_warnings')
            ->whereIn('student_id', $studentIds)
            ->where('occurred_at', '>=', $start)
            ->where('occurred_at', '<', $end)
            ->orderBy('occurred_at')
            ->get();
    }

    private function coverageFor(array $studentIds, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($studentIds === []) {
            return collect();
        }

        return DB::table('school_context_coverages')
            ->whereIn('student_id', $studentIds)
            ->whereDate('starts_on', '<=', $to->toDateString())
            ->whereDate('ends_on', '>=', $from->toDateString())
            ->orderBy('starts_on')
            ->get();
    }

    private function availability(Collection $coverage, array $studentIds, CarbonImmutable $from, CarbonImmutable $to): string
    {
        if ($coverage->isEmpty()) {
            return 'unavailable';
        }

        $fullyCovered = collect($studentIds)->every(
            fn (int $studentId): bool => $this->isFullyCovered($coverage, $studentId, $from, $to),
        );

        if ($fullyCovered) {
            return 'available';
        }

        return $coverage->contains(fn ($row): bool => in_array($row->status, ['available', 'partial'], true))
            ? 'partial'
            : 'unavailable';
    }

    private function isSynthetic(Collection $attendance, Collection $warnings, Collection $coverage): bool
    {
        return $attendance->concat($warnings)->concat($coverage)->isNotEmpty()
            && $attendance->concat($warnings)->concat($coverage)->every(fn ($row): bool => $row->source === 'synthetic');
    }

    private function isFullyCovered(Collection $coverage, int $studentId, CarbonImmutable $from, CarbonImmutable $to): bool
    {
        return collect(self::DATA_TYPES)->every(
            fn (string $dataType): bool => $this->hasFullCoverage($coverage, $studentId, $dataType, $from, $to),
        );
    }

    private function hasFullCoverage(
        Collection $coverage,
        int $studentId,
        string $dataType,
        CarbonImmutable $from,
        CarbonImmutable $to,
    ): bool {
        $rows = $coverage
            ->filter(fn ($row): bool => (int) $row->student_id === $studentId
                && $row->data_type === $dataType
                && $row->status === 'available')
            ->sortBy('starts_on');
        $coveredThrough = $from->subDay();

        foreach ($rows as $row) {
            $rowStart = CarbonImmutable::parse($row->starts_on, config('app.school_timezone'));
            $rowEnd = CarbonImmutable::parse($row->ends_on, config('app.school_timezone'));
            if ($rowStart->gt($coveredThrough->addDay())) {
                return false;
            }
            if ($rowEnd->gt($coveredThrough)) {
                $coveredThrough = $rowEnd;
            }
            if ($coveredThrough->gte($to)) {
                return true;
            }
        }

        return false;
    }

    private function coverageDescriptions(Collection $coverage): array
    {
        return $coverage->map(fn ($row): array => [
            'from' => $row->starts_on,
            'to' => $row->ends_on,
            'status' => $row->status,
            'description' => sprintf('%s: %s; fuente %s.', $row->data_type, $row->status, $row->source),
        ])->unique()->values()->all();
    }

    private function emptyCounts(): array
    {
        return array_fill_keys(self::COUNT_KEYS, 0);
    }

    private function increment(array &$target, string $key, string $count): void
    {
        $target[$key] ??= $this->emptyCounts();
        $target[$key][$count]++;
    }

    private function periodRows(array $periods): array
    {
        ksort($periods);

        return collect($periods)->map(fn (array $counts, string $date): array => [
            'date' => $date,
            'label' => CarbonImmutable::parse($date, config('app.school_timezone'))->format('d/m/Y'),
            'absences' => $counts['absences'] ?? 0,
            'late_arrivals' => $counts['late_arrivals'] ?? 0,
            'warnings' => $counts['warnings'] ?? 0,
        ])->values()->all();
    }

    private function localDate(mixed $timestamp): string
    {
        return CarbonImmutable::parse($timestamp)->setTimezone(config('app.school_timezone'))->toDateString();
    }

    private function period(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return ['from' => $from->toDateString(), 'to' => $to->toDateString()];
    }
}
