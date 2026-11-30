<?php

namespace App\Livewire\Students;

use App\Enums\Emotion;
use App\Enums\HelpLevel;
use App\Enums\HelpStatus;
use App\Enums\Moment;
use App\Models\CheckIn\CheckIn;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Incident\Incident;
use App\Models\Student\Student;
use App\Services\RiskSignals\RiskSignalsService;
use App\Services\SchoolContext\SchoolContextReadService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    private const DIFFICULT_EMOTIONS = [Emotion::Bad, Emotion::Sad, Emotion::Angry, Emotion::Scared];

    #[Locked]
    public int $studentId;

    public function mount(int $studentId): void
    {
        $student = Student::query()->with(['tutor:id,name'])->withCount('devices')->findOrFail($studentId);
        $this->authorize('view', $student);
        $this->studentId = $student->id;
    }

    public function render(): View
    {
        $student = Student::query()->with(['tutor:id,name'])->withCount('devices')->findOrFail($this->studentId);
        $this->authorize('view', $student);
        $riskSignals = app(RiskSignalsService::class)->evaluate($student);
        $timezone = (string) config('app.school_timezone', 'Europe/Madrid');
        $to = CarbonImmutable::now($timezone)->endOfDay();
        $from = $to->subDays(29)->startOfDay();

        $checkIns = $student->checkIns()
            ->with('zone:id,name')
            ->latest()
            ->limit(30)
            ->get();
        $helpRequests = $student->helpRequests()
            ->with('zone:id,name')
            ->latest()
            ->limit(30)
            ->get();
        $incidents = $student->incidents()
            ->with(['zone:id,name', 'reporter:id,name'])
            ->withExists('witnessReport')
            ->latest('occurred_at')
            ->orderByDesc('incidents.id')
            ->get();
        $schoolContext = ['summary' => null, 'history' => null];
        if (class_exists(SchoolContextReadService::class)) {
            $contextReader = app(SchoolContextReadService::class);
            $schoolContext = [
                'summary' => $contextReader->summaryForStudent($student, $from, $to),
                'history' => $contextReader->historyForStudent($student, $from, $to),
            ];
        }
        $timeline = $this->timeline($checkIns, $helpRequests, $incidents, $schoolContext['history']);
        $matrix = $this->emotionMatrix($student, $from, $to);
        $lmsActivity = $student->lmsActivity()->orderByDesc('day')->limit(30)->get();
        $latestLmsActivity = $lmsActivity->first();
        $lmsActivity = $lmsActivity->sortBy('day')->values();

        return view('livewire.students.show', [
            'student' => $student,
            'riskSignals' => $riskSignals,
            'checkIns' => $checkIns,
            'helpRequests' => $helpRequests,
            'incidents' => $incidents,
            'timeline' => $timeline,
            'lmsActivity' => $lmsActivity,
            'latestLmsActivity' => $latestLmsActivity,
            'matrix' => $matrix,
            'weeklyRows' => $this->weeklyDifficultRows($student, $from, $to),
            'periodFrom' => $from,
            'periodTo' => $to,
            'schoolContext' => $schoolContext,
            'emotionLabels' => $this->emotionLabels(),
            'momentLabels' => $this->momentLabels(),
            'helpStatusLabels' => $this->helpStatusLabels(),
            'helpLevelLabels' => $this->helpLevelLabels(),
        ])->layout('layouts.app.sidebar', ['title' => 'Ficha del alumno']);
    }

    private function timeline(Collection $checkIns, Collection $helpRequests, Collection $incidents, ?array $contextHistory): Collection
    {
        $timeline = $checkIns->map(fn (CheckIn $checkIn): array => [
            'date' => $checkIn->created_at,
            'kind' => '¿Cómo estoy?',
            'detail' => $this->emotionLabels()[$checkIn->emotion->value] ?? 'Respuesta registrada',
            'place' => $checkIn->zone?->name,
        ])->concat($helpRequests->map(fn (HelpRequest $request): array => [
            'date' => $request->created_at,
            'kind' => 'Petición de ayuda',
            'detail' => ($this->helpLevelLabels()[$request->level->value] ?? 'Petición registrada')
                .' · '.$this->helpStatusLabels()[$request->status->value],
            'place' => $request->zone?->name,
        ]))->concat($incidents->map(fn (Incident $incident): array => [
            'date' => $incident->occurred_at,
            'kind' => $incident->witness_report_exists ? 'Incidencia de testigo anónimo' : 'Incidencia del profesorado',
            'detail' => $this->incidentTypeLabel($incident->type),
            'place' => $incident->zone?->name,
        ]))->sortByDesc('date');

        if ($contextHistory !== null) {
            $events = collect($contextHistory['attendance'] ?? [])->map(fn (array $event): array => [
                'date' => CarbonImmutable::parse($event['date']),
                'kind' => match ($event['type'] ?? '') {
                    'absence' => 'Falta de asistencia',
                    'late_arrival' => 'Retraso',
                    default => 'Registro',
                },
                'detail' => ($event['justification'] ?? null) === 'justified' ? 'Justificada'
                    : (($event['justification'] ?? null) === 'unjustified' ? 'Sin justificación' : 'Justificación desconocida'),
                'place' => $event['source'] ?? 'Fuente no indicada',
            ])->concat(collect($contextHistory['warnings'] ?? [])->map(fn (array $event): array => [
                'date' => CarbonImmutable::parse($event['date']),
                'kind' => 'Amonestación',
                'detail' => ($event['description'] ?? null) ?: ($event['category'] ?? 'Registro disponible'),
                'place' => $event['source'] ?? 'Fuente no indicada',
            ]));
            $timeline = $timeline->concat($events);
        }

        return $timeline->sortByDesc('date')->take(40)->values();
    }

    private function incidentTypeLabel(string $type): string
    {
        return match ($type) {
            'exclusion' => 'Exclusión',
            'teasing' => 'Burlas',
            'conflict' => 'Conflicto',
            default => 'Otra situación',
        };
    }

    /**
     * @return array{days: list<array{date: CarbonImmutable, values: array<string, ?string>}>, moments: array<string, string>}
     */
    private function emotionMatrix(Student $student, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $moments = $this->momentLabels();
        $rows = $student->checkIns()
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'created_at', 'moment', 'emotion'])
            ->groupBy(fn (CheckIn $checkIn): string => $checkIn->created_at->timezone($from->timezone)->toDateString());
        $days = [];
        for ($date = $from; $date->lte($to); $date = $date->addDay()) {
            $values = [];
            foreach ($moments as $moment => $label) {
                $checkIn = $rows->get($date->toDateString(), collect())
                    ->first(fn (CheckIn $record): bool => $record->moment->value === $moment);
                $values[$moment] = $checkIn ? ($this->emotionLabels()[$checkIn->emotion->value] ?? $checkIn->emotion->value) : null;
            }
            $days[] = ['date' => $date, 'values' => $values];
        }

        return ['days' => $days, 'moments' => $moments];
    }

    /**
     * Por semana, cuántas respuestas fueron difíciles (Mal, Triste, Me he enfadado, Tengo miedo)
     * sobre el total que dio el alumno esa semana.
     *
     * @return list<array{label: string, value: int, max: int, text: string}>
     */
    private function weeklyDifficultRows(Student $student, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $weeks = $student->checkIns()
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'created_at', 'emotion'])
            ->groupBy(fn (CheckIn $checkIn): string => $checkIn->created_at->timezone($from->timezone)->startOfWeek()->toDateString())
            ->sortKeys();

        return $weeks->map($this->weekRow(...))->values()->all();
    }

    /**
     * @param  Collection<int, CheckIn>  $checkIns
     * @return array{label: string, value: int, max: int, text: string}
     */
    private function weekRow(Collection $checkIns, string $weekStart): array
    {
        $difficult = $checkIns->filter(fn (CheckIn $checkIn): bool => in_array($checkIn->emotion, self::DIFFICULT_EMOTIONS, true))->count();
        $total = $checkIns->count();

        return [
            'label' => 'Semana del '.CarbonImmutable::parse($weekStart)->format('d/m'),
            'value' => $difficult,
            'max' => $total,
            'text' => "{$difficult} de {$total}",
        ];
    }

    /**
     * @return array<string, string>
     */
    private function emotionLabels(): array
    {
        return [
            Emotion::Good->value => 'Bien',
            Emotion::Okay->value => 'Regular',
            Emotion::Bad->value => 'Mal',
            Emotion::Sad->value => 'Triste',
            Emotion::Angry->value => 'Me he enfadado',
            Emotion::Scared->value => 'Tengo miedo',
            Emotion::DontKnow->value => 'No lo sé',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function momentLabels(): array
    {
        return [
            Moment::Arrival->value => 'Al llegar',
            Moment::AfterBreak->value => 'Después del recreo',
            Moment::Other->value => 'Otro momento',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function helpStatusLabels(): array
    {
        return [
            HelpStatus::Sent->value => 'Enviada',
            HelpStatus::Seen->value => 'Vista',
            HelpStatus::OnTheWay->value => 'En camino',
            HelpStatus::Resolved->value => 'Resuelta',
            HelpStatus::Cancelled->value => 'Cancelada',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function helpLevelLabels(): array
    {
        return [
            HelpLevel::Uncomfortable->value => 'No estoy a gusto',
            HelpLevel::Scared->value => 'Tengo miedo',
            HelpLevel::Urgent->value => 'Necesito ayuda ya',
        ];
    }
}
