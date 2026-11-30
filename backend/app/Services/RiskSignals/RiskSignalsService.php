<?php

namespace App\Services\RiskSignals;

use App\Enums\AttentionLevel;
use App\Enums\HelpLevel;
use App\Enums\HelpStatus;
use App\Models\Student\Student;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

final class RiskSignalsService
{
    private string $timezone;

    /** @var array<string, mixed> */
    private array $config;

    public function __construct()
    {
        $this->timezone = (string) config('risk.timezone', 'Europe/Madrid');
        $this->config = (array) config('risk.rules', []);
    }

    public function evaluate(Student $student, ?DateTimeInterface $at = null): RiskSignalsResult
    {
        return $this->evaluateMany([$student], $at)[$student->getKey()];
    }

    /**
     * Los estudiantes deben estar previamente limitados por el llamante a su ámbito autorizado.
     *
     * @param  iterable<Student>  $students
     * @return array<int|string, RiskSignalsResult>
     */
    public function evaluateMany(iterable $students, ?DateTimeInterface $at = null): array
    {
        $students = $students instanceof EloquentCollection ? $students : new EloquentCollection($students);
        $students->loadMissing([
            'checkIns', 'helpRequests', 'incidents', 'devices', 'scheduleSlots', 'lmsActivity',
        ]);

        $evaluatedAt = CarbonImmutable::instance($at ?? now())->setTimezone($this->timezone);
        $results = [];

        foreach ($students as $student) {
            $outcomes = [
                'R1' => $this->r1($student, $evaluatedAt),
                'R2' => $this->r2($student, $evaluatedAt),
                'R3' => $this->r3($student, $evaluatedAt),
                'R4' => $this->r4($student, $evaluatedAt),
                'R5' => $this->r5($student, $evaluatedAt),
                'R6' => $this->r6($student, $evaluatedAt),
                'R7' => $this->r7($student, $evaluatedAt),
                'R8' => $this->r8($student, $evaluatedAt),
            ];
            $results[$student->getKey()] = $this->aggregate($student, $outcomes, $evaluatedAt);
        }

        return $results;
    }

    private function r1(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $window = $this->weekdaysBefore($at, (int) $this->threshold('r1', 'days', 5));
        $records = $student->checkIns->filter(fn ($row): bool => $this->inDays($row->created_at, $window)
            && $this->value($row->moment) === 'after_break');
        $negative = $records->filter(fn ($row): bool => in_array($this->value($row->emotion), ['sad', 'bad', 'angry', 'scared'], true));
        $days = $records->map(fn ($row): string => $this->dateKey($row->created_at))->unique()->count();
        $hits = $negative->map(fn ($row): string => $this->dateKey($row->created_at))->unique()->count();
        $minimum = (int) $this->threshold('r1', 'minimum_recorded_days', 3);
        $status = $days < $minimum ? RuleStatus::Insufficient : ($hits >= (int) $this->threshold('r1', 'threshold', 3) ? RuleStatus::Active : RuleStatus::Inactive);

        return $this->outcome('R1', $status, $status === RuleStatus::Active
            ? "Ha marcado una emoción negativa después del recreo {$hits} de {$window['count']} días laborables."
            : ($status === RuleStatus::Insufficient ? 'Hay pocos registros después del recreo para valorar este patrón.' : "No aparece el patrón: {$hits} de {$window['count']} días laborables."),
            $window, ['negative_days' => $hits, 'recorded_days' => $days, 'expected_days' => $window['count'], 'negative_records' => $negative->count()],
            $negative->pluck('id')->all(), $days >= $minimum, 'Se necesitan registros en al menos '.$minimum.' días; los días sin registro no se cuentan como positivos.');
    }

    private function r2(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $recentDays = (int) $this->threshold('r2', 'recent_days', 14);
        $baseDays = (int) $this->threshold('r2', 'baseline_days', 28);
        $recentStart = $at->startOfDay()->subDays($recentDays - 1);
        $baseEnd = $recentStart->subDay()->endOfDay();
        $baseStart = $baseEnd->subDays($baseDays - 1)->startOfDay();
        $rows = $student->checkIns->filter(fn ($row): bool => $row->created_at && $this->between($row->created_at, $baseStart, $at));
        $recent = $rows->filter(fn ($row): bool => $this->between($row->created_at, $recentStart, $at));
        $base = $rows->filter(fn ($row): bool => $this->between($row->created_at, $baseStart, $baseEnd));
        $negative = fn ($row): bool => in_array($this->value($row->emotion), ['sad', 'bad', 'angry', 'scared'], true);
        $minRecent = (int) $this->threshold('r2', 'minimum_samples', 5);
        $minBase = (int) $this->threshold('r2', 'minimum_baseline_samples', 8);
        $available = $recent->count() >= $minRecent && $base->count() >= $minBase;
        $change = $available ? ($recent->filter($negative)->count() / $recent->count()) - ($base->filter($negative)->count() / $base->count()) : null;
        $active = $change !== null && $change >= (float) $this->threshold('r2', 'change_threshold', 0.25);
        $status = ! $available ? RuleStatus::Insufficient : ($active ? RuleStatus::Active : RuleStatus::Inactive);
        $reason = $active ? 'Ha aumentado la proporción de emociones negativas respecto a su línea base.'
            : ($available ? 'No se observa el aumento configurado respecto a su línea base.' : 'No hay suficientes registros recientes y de línea base para comparar.');

        return $this->outcome('R2', $status, $reason, $this->period($baseStart, $at, "{$baseDays} días previos y {$recentDays} recientes"),
            ['recent_samples' => $recent->count(), 'baseline_samples' => $base->count(), 'change' => $change,
                'recent_negative' => $recent->filter($negative)->count(), 'baseline_negative' => $base->filter($negative)->count()],
            $rows->pluck('id')->all(), $available, 'Comparación provisional de proporciones; muestras mínimas configurables.');
    }

    private function r3(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $days = (int) $this->threshold('r3', 'days', 7);
        $start = $at->startOfDay()->subDays($days - 1);
        $rows = $student->helpRequests->filter(fn ($row): bool => $row->created_at && $this->between($row->created_at, $start, $at)
            && $this->value($row->status) !== HelpStatus::Cancelled->value);
        $urgent = $rows->filter(fn ($row): bool => $this->value($row->level) === HelpLevel::Urgent->value);
        $count = $rows->unique('id')->count();
        $active = $count >= (int) $this->threshold('r3', 'threshold', 2);
        $status = $active ? RuleStatus::Active : RuleStatus::Inactive;

        return $this->outcome('R3', $status, $active ? "Ha pedido ayuda {$count} veces en los últimos {$days} días." : "Ha pedido ayuda {$count} veces; todavía no alcanza el umbral.",
            $this->period($start, $at, "{$days} días"), ['requests' => $count, 'urgent_requests' => $urgent->unique('id')->count()],
            $rows->pluck('id')->all(), true, 'Se excluyen peticiones canceladas. Cada fila válida cuenta una vez; no existe clave de duplicado fiable.');
    }

    private function r4(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $days = (int) $this->threshold('r4', 'days', 14);
        $start = $at->startOfDay()->subDays($days - 1);
        $rows = $student->incidents->filter(fn ($row): bool => $row->occurred_at && $this->between($row->occurred_at, $start, $at))->unique('id');
        $count = $rows->count();
        $active = $count >= (int) $this->threshold('r4', 'threshold', 2);

        return $this->outcome('R4', $active ? RuleStatus::Active : RuleStatus::Inactive,
            $active ? "Aparece en {$count} incidencias vinculadas explícitamente en {$days} días." : "Aparece en {$count} incidencias vinculadas explícitamente; no alcanza el umbral.",
            $this->period($start, $at, "{$days} días"), ['incidents' => $count], $rows->pluck('id')->all(), true,
            'Solo cuentan incidencias con relación explícita; no se asocian avisos testigo anónimos. No son pruebas de acoso.');
    }

    private function r5(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $devices = $student->devices;
        $days = (int) $this->threshold('r5', 'days', 4);
        $window = $this->weekdaysBefore($at, $days);
        if ($devices->isEmpty()) {
            return $this->outcome('R5', RuleStatus::NotApplicable, 'No hay pulsera vinculada; esta regla no se aplica.', $window,
                ['missing_expected_days' => null, 'check_ins' => 0], [], false, 'Sin dispositivo no hay expectativa de check-in.');
        }
        $linkedAt = $devices->min('created_at');
        $historyDays = (int) $this->threshold('r5', 'minimum_history_days', 10);
        if (! $linkedAt || CarbonImmutable::parse($linkedAt)->setTimezone($this->timezone)->startOfDay()->gt($window['start'])
            || $student->checkIns->count() < $historyDays || $student->scheduleSlots->isEmpty()) {
            return $this->outcome('R5', RuleStatus::Insufficient, 'No hay historial, vinculación o expectativa horaria suficiente para valorar ausencias.', $window,
                ['missing_expected_days' => null, 'historical_check_ins' => $student->checkIns->count()], [], false,
                'Se exige pulsera previa, historial y horario. El calendario lectivo, festivos y cobertura/outages no están disponibles.');
        }

        return $this->outcome('R5', RuleStatus::Insufficient, 'El horario no confirma con certeza los días lectivos ni la cobertura de la pulsera.', $window,
            ['missing_expected_days' => null, 'check_ins' => 0], [], false,
            'Sin calendario escolar y datos de cobertura/outages, no se afirma ausencia de check-ins.');
    }

    private function r6(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $days = (int) $this->threshold('r6', 'days', 14);
        $start = $at->startOfDay()->subDays($days - 1);
        $rows = $student->checkIns->filter(fn ($row): bool => $row->created_at && $this->between($row->created_at, $start, $at)
            && $this->value($row->emotion) === 'dont_know');
        $groups = $rows->groupBy(fn ($row): string => $this->value($row->moment));
        $winner = $groups->sortByDesc(fn (Collection $group): int => $group->count())->first();
        $count = $winner?->count() ?? 0;
        $active = $count >= (int) $this->threshold('r6', 'threshold', 3);

        return $this->outcome('R6', $active ? RuleStatus::Active : RuleStatus::Inactive,
            $active ? "Ha marcado «No lo sé» {$count} veces en el mismo momento del día." : 'No se repite «No lo sé» en un mismo momento con la frecuencia configurada.',
            $this->period($start, $at, "{$days} días"), ['dont_know' => $rows->count(), 'same_moment' => $count, 'moment' => $winner?->first() ? $this->value($winner->first()->moment) : null],
            $winner?->pluck('id')->all() ?? [], true, 'Umbral provisional configurable; no interpreta el motivo de la respuesta.');
    }

    private function r7(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $rows = $student->lmsActivity->sortBy('day')->groupBy(fn ($row): string => (string) $row->day);
        $recentDays = (int) $this->threshold('r7', 'recent_days', 7);
        $baselineDays = (int) $this->threshold('r7', 'baseline_days', 28);
        $recentStart = $at->startOfDay()->subDays($recentDays - 1);
        $baseStart = $recentStart->subDays($baselineDays);
        $base = $rows->filter(fn ($group, string $day): bool => CarbonImmutable::parse($day)->betweenIncluded($baseStart, $recentStart->subDay()));
        $recent = $rows->filter(fn ($group, string $day): bool => CarbonImmutable::parse($day)->betweenIncluded($recentStart, $at));
        $access = fn (Collection $period): int => $period->filter(fn (Collection $group): bool => $group->last()->last_access_at !== null)->count();
        $baselineAccess = $access($base);
        $recentAccess = $access($recent);
        $required = (int) $this->threshold('r7', 'minimum_baseline_access_days', 5);
        $adequate = $baselineAccess >= $required && $base->count() >= $required;
        $regular = $adequate && ($baselineAccess / max($base->count(), 1) * 7) >= (int) $this->threshold('r7', 'prior_regular_days_per_week', 4);
        $active = $regular && $recentAccess === 0 && $recent->count() >= min(5, $recentDays);
        $status = ! $adequate || ! $recent->count() ? RuleStatus::Insufficient : ($active ? RuleStatus::Active : RuleStatus::Inactive);

        return $this->outcome('R7', $status, $active ? 'No registra accesos recientes tras un uso habitual en su línea base.' : ($status === RuleStatus::Insufficient ? 'Las instantáneas de Aules no bastan para comparar el acceso.' : 'No aparece una interrupción del acceso respecto a su línea base.'),
            $this->period($baseStart, $at, "{$baselineDays} días de línea base y {$recentDays} recientes"),
            ['baseline_access_days' => $baselineAccess, 'baseline_snapshots' => $base->count(), 'recent_access_days' => $recentAccess, 'recent_snapshots' => $recent->count()],
            $rows->flatten()->pluck('id')->all(), $adequate && $recent->count() > 0, 'Se cuentan días con last_access_at, no filas/syncs. Solo contexto académico.');
    }

    private function r8(Student $student, CarbonImmutable $at): RuleOutcome
    {
        $days = (int) $this->threshold('r8', 'recent_days', 14);
        $start = $at->startOfDay()->subDays($days - 1);
        $baseStart = $start->subDays((int) $this->threshold('r8', 'baseline_days', 28));
        $snapshots = $student->lmsActivity->filter(fn ($row): bool => CarbonImmutable::parse($row->day)->betweenIncluded($baseStart, $at))->sortBy('day');
        $base = $snapshots->filter(fn ($row): bool => CarbonImmutable::parse($row->day)->lt($start));
        $recent = $snapshots->filter(fn ($row): bool => CarbonImmutable::parse($row->day)->gte($start));
        $dueDelta = $this->delta($base, $recent, 'assignments_due');
        $submittedDelta = $this->delta($base, $recent, 'assignments_submitted');
        $submissionDrop = $dueDelta !== null && $dueDelta > 0 && $submittedDelta !== null
            ? 1 - ($submittedDelta / $dueDelta) : null;
        $gradesBase = $base->pluck('grade_percent')->filter(fn ($v): bool => $v !== null);
        $gradesRecent = $recent->pluck('grade_percent')->filter(fn ($v): bool => $v !== null);
        $gradeDrop = $gradesBase->count() >= (int) $this->threshold('r8', 'minimum_grade_samples', 3)
            && $gradesRecent->count() >= (int) $this->threshold('r8', 'minimum_grade_samples', 3)
            ? $gradesBase->avg() - $gradesRecent->avg() : null;
        $active = ($submissionDrop !== null && $submissionDrop >= (float) $this->threshold('r8', 'submission_rate_drop', 0.30))
            || ($gradeDrop !== null && $gradeDrop >= (float) $this->threshold('r8', 'grade_drop_points', 10));
        $available = $dueDelta !== null && $dueDelta >= (int) $this->threshold('r8', 'minimum_due_delta', 3) || $gradeDrop !== null;
        $status = ! $available ? RuleStatus::Insufficient : ($active ? RuleStatus::Active : RuleStatus::Inactive);

        return $this->outcome('R8', $status, $active ? 'Las instantáneas muestran un descenso de entregas o calificaciones frente a su línea base.' : ($available ? 'No se observa el descenso configurado en entregas o calificaciones.' : 'No hay instantáneas suficientes para comparar entregas o calificaciones.'),
            $this->period($baseStart, $at, 'Línea base y periodo reciente'), ['baseline_snapshots' => $base->count(), 'recent_snapshots' => $recent->count(), 'due_delta' => $dueDelta, 'submitted_delta' => $submittedDelta, 'submission_drop' => $submissionDrop, 'grade_drop_points' => $gradeDrop],
            $snapshots->pluck('id')->all(), $available, 'Se comparan deltas de instantáneas acumuladas y medias de notas; no se atribuyen tareas individuales omitidas.');
    }

    /** @param array<string, RuleOutcome> $outcomes */
    private function aggregate(Student $student, array $outcomes, CarbonImmutable $at): RiskSignalsResult
    {
        $nonAcademic = array_filter($outcomes, fn (RuleOutcome $rule): bool => ! $rule->academic && $rule->status === RuleStatus::Active);
        $active = array_filter($outcomes, fn (RuleOutcome $rule): bool => $rule->status === RuleStatus::Active);
        $priority = count($active) >= 3 && count($nonAcademic) > 0;
        $level = $priority ? AttentionLevel::Priority : (count($nonAcademic) > 0 ? AttentionLevel::Watch : AttentionLevel::None);
        $applicable = array_filter($outcomes, fn (RuleOutcome $r): bool => $r->status !== RuleStatus::NotApplicable);
        $available = count(array_filter($applicable, fn (RuleOutcome $r): bool => $r->coverage['available']));
        $coverage = $available === count($applicable) && $available > 0 ? 'adequate' : ($available === 0 ? 'insufficient' : 'partial');
        $explanation = $level === AttentionLevel::Priority ? 'Conviene revisar con prioridad: coinciden al menos tres señales, incluida una no académica.'
            : ($level === AttentionLevel::Watch ? 'Hay señales observables que conviene revisar; no son un diagnóstico.' : ($coverage === 'adequate' ? 'No se detectan señales con la cobertura disponible.' : 'Información insuficiente o parcial; no equivale a ausencia de malestar.'));

        return new RiskSignalsResult($student->getKey(), $level, $explanation, $coverage, $outcomes, $at->toIso8601String());
    }

    /** @param array{start: CarbonImmutable, end: CarbonImmutable, count: int} $window
     * @param  array<string, int|float|string|null>  $counts
     * @param  list<int|string>  $evidence
     */
    private function outcome(string $key, RuleStatus $status, string $reason, array $window, array $counts, array $evidence, bool $available, string $coverage): RuleOutcome
    {
        return new RuleOutcome($key, $status, $reason, ['start' => $window['start']->toDateString(), 'end' => $window['end']->toDateString(), 'label' => $window['label']],
            $counts, $evidence, ['available' => $available, 'reason' => $coverage], in_array($key, ['R7', 'R8'], true));
    }

    private function threshold(string $rule, string $key, int|float $default): int|float
    {
        return $this->config[$rule][$key] ?? $default;
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable, count: int, label: string} */
    private function weekdaysBefore(CarbonImmutable $at, int $count): array
    {
        $days = [];
        $cursor = $at->startOfDay();
        while (count($days) < $count) {
            $cursor = $cursor->subDay();
            if ($cursor->isWeekday()) {
                $days[] = $cursor;
            }
        }

        return ['start' => end($days), 'end' => $days[0], 'count' => $count, 'label' => "{$count} weekdays (holiday calendar unavailable)"];
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable, count: int, label: string} */
    private function period(CarbonImmutable $start, CarbonImmutable $end, string $label): array
    {
        return ['start' => $start, 'end' => $end, 'count' => 0, 'label' => $label];
    }

    private function inDays(mixed $date, array $window): bool
    {
        if (! $date) {
            return false;
        }
        $value = CarbonImmutable::parse($date)->setTimezone($this->timezone);

        return $value->betweenIncluded($window['start'], $window['end']->endOfDay());
    }

    private function between(mixed $date, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return CarbonImmutable::parse($date)->setTimezone($this->timezone)->betweenIncluded($start, $end);
    }

    private function dateKey(mixed $date): string
    {
        return CarbonImmutable::parse($date)->setTimezone($this->timezone)->toDateString();
    }

    private function value(mixed $value): ?string
    {
        return is_object($value) && property_exists($value, 'value') ? $value->value : (is_string($value) ? $value : null);
    }

    private function delta(Collection $baseline, Collection $recent, string $field): ?int
    {
        if ($baseline->isEmpty() || $recent->isEmpty()) {
            return null;
        }

        return (int) $recent->last()->{$field} - (int) $baseline->last()->{$field};
    }
}
