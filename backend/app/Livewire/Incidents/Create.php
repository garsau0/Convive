<?php

namespace App\Livewire\Incidents;

use App\Enums\IncidentStudentRole;
use App\Enums\UserRole;
use App\Enums\WitnessReportStatus;
use App\Models\Incident\Incident;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use App\Models\Zone\Zone;
use App\Services\Incidents\IncidentNarrativeResolver;
use App\Services\OpenRouter\IncidentInterpreter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;
use Throwable;

class Create extends Component
{
    private const TYPES = ['exclusion', 'teasing', 'conflict', 'other'];

    public string $narrative = '';

    public string $type = 'other';

    public string $zoneId = '';

    public string $occurredDate = '';

    public string $occurredTime = '';

    public string $description = '';

    public string $studentSearch = '';

    public array $selectedStudents = [];

    public array $ambiguousCandidates = [];

    public array $candidateSelections = [];

    public bool $interpreted = false;

    public bool $manual = false;

    public string $feedback = '';

    #[Locked]
    public string $interpretedNarrativeHash = '';

    #[Locked]
    public ?int $witnessReportId = null;

    public bool $zoneEstimated = false;

    public bool $timeEstimated = false;

    public array $unknowns = [];

    public function mount(IncidentNarrativeResolver $resolver, IncidentInterpreter $interpreter): void
    {
        $this->authorizeTeacher();
        $now = CarbonImmutable::now(config('app.school_timezone'));
        $this->occurredDate = $now->toDateString();
        $this->occurredTime = $now->format('H:i');

        $reportId = request()->integer('witness_report');
        if ($reportId > 0) {
            $this->loadWitnessReport($reportId);

            if (request()->boolean('analyze_with_ai')) {
                $this->interpret($resolver, $interpreter);
            }
        }
    }

    public function updatedNarrative(): void
    {
        $this->interpreted = false;
        $this->interpretedNarrativeHash = '';
        $this->manual = false;
        $this->unknowns = [];
        $this->selectedStudents = [];
        $this->ambiguousCandidates = [];
        $this->candidateSelections = [];
    }

    public function useManual(): void
    {
        $this->authorizeTeacher();
        $this->manual = true;
        $this->interpreted = false;
        $this->description = trim($this->narrative);
    }

    public function backToNarrative(): void
    {
        $this->interpreted = false;
        $this->interpretedNarrativeHash = '';
        $this->manual = false;
        $this->unknowns = [];
    }

    public function interpret(IncidentNarrativeResolver $resolver, IncidentInterpreter $interpreter): void
    {
        $this->authorizeTeacher();
        $this->validate(['narrative' => ['required', 'string', 'min:4', 'max:2000']]);

        $witnessReport = $this->witnessReportId === null
            ? null
            : WitnessReport::query()->findOrFail($this->witnessReportId);
        if ($witnessReport !== null) {
            $this->authorize('review', $witnessReport);
        }
        $referenceAt = $witnessReport?->created_at
            ? CarbonImmutable::instance($witnessReport->created_at)->setTimezone(config('app.school_timezone'))
            : null;

        if ($witnessReport !== null && ! $this->canAnalyzeWitnessReports()) {
            $this->feedback = 'El análisis externo solo está disponible en el entorno controlado de demostración. Puedes continuar manualmente.';

            return;
        }

        try {
            $safeNarrative = $resolver->maskStudents($this->narrative, auth()->user());
            $context = $resolver->modelContext($safeNarrative['mentions'], auth()->user(), $referenceAt);
        } catch (Throwable $exception) {
            Log::warning('Incidencias: error local al preparar nombres.', ['exception' => $exception::class]);
            $this->feedback = 'No se pudo preparar el relato. Puedes registrar los datos manualmente.';

            return;
        }

        try {
            $result = $interpreter->interpret($safeNarrative['masked'], $safeNarrative['mentions'], $context);
        } catch (RuntimeException $exception) {
            $this->feedback = $exception->getMessage();

            return;
        } catch (Throwable $exception) {
            Log::warning('Incidencias: error local durante interpretación.', ['exception' => $exception::class]);
            $this->feedback = 'No se pudo interpretar el relato. Puedes registrar los datos manualmente.';

            return;
        }

        $this->type = $result['type'];
        $this->unknowns = $result['unknowns'];
        $this->description = str_replace(
            array_keys($safeNarrative['originals']),
            array_values($safeNarrative['originals']),
            $result['objective_description']
        );
        $this->ambiguousCandidates = [];
        $this->selectedStudents = [];
        foreach ($result['participant_refs'] as $reference) {
            $ids = $safeNarrative['mentions'][$reference] ?? [];
            if (count($ids) === 1 && ! in_array($reference, $safeNarrative['fuzzy_refs'], true)) {
                $this->selectedStudents[$ids[0]] = IncidentStudentRole::Involved->value;
            } elseif (count($ids) > 0) {
                $this->ambiguousCandidates[$reference] = $ids;
            }
        }

        try {
            $zones = Zone::query()->orderBy('name')->get();
            $matchedZone = $witnessReport?->zone_id !== null
                ? $zones->firstWhere('id', $witnessReport->zone_id)
                : $resolver->matchZone($result['zone'], $zones);
            $declaredMoment = $witnessReport?->when_label;
            $temporalReference = filled($declaredMoment) ? $declaredMoment : $result['temporal_reference'];
            $moment = $resolver->resolveMoment(
                $this->narrative,
                $temporalReference,
                $declaredMoment === 'Ahora' || (blank($declaredMoment) && $result['ongoing']),
                $context['recess_slots'],
                $referenceAt,
            );
        } catch (Throwable $exception) {
            Log::warning('Incidencias: error local al resolver zona o fecha.', ['exception' => $exception::class]);
            $this->feedback = 'No se pudieron completar los datos automáticamente. Puedes continuar manualmente.';
            $this->interpreted = false;
            $this->manual = true;
            $this->description = trim($this->narrative);

            return;
        }

        $this->zoneId = (string) ($matchedZone?->id ?? '');
        $this->zoneEstimated = $witnessReport?->zone_id !== null
            ? false
            : $matchedZone !== null && ! $resolver->isZoneMentioned($this->narrative, $matchedZone);
        [$this->occurredDate, $this->occurredTime] = explode('T', $moment['value'], 2);
        $this->timeEstimated = $witnessReport?->when_label === 'Ahora' ? false : $moment['estimated'];
        $this->interpreted = true;
        $this->interpretedNarrativeHash = hash('sha256', trim($this->narrative));
        $this->manual = false;
        $this->feedback = '';
    }

    public function addStudent(int $studentId): void
    {
        $this->authorizeTeacher();
        $student = Student::query()->visibleTo(auth()->user())->findOrFail($studentId);
        $this->selectedStudents[$student->id] ??= IncidentStudentRole::Involved->value;
        $this->studentSearch = '';
    }

    public function removeStudent(int $studentId): void
    {
        unset($this->selectedStudents[$studentId]);
    }

    public function chooseCandidate(string $reference, int $studentId): void
    {
        $this->authorizeTeacher();
        abort_unless(in_array($studentId, $this->ambiguousCandidates[$reference] ?? [], true), 404);
        Student::query()->visibleTo(auth()->user())->findOrFail($studentId);
        $this->candidateSelections[$reference] = $studentId;
        $this->selectedStudents[$studentId] = IncidentStudentRole::Involved->value;
    }

    public function save(): mixed
    {
        $this->authorizeTeacher();
        if ($this->interpreted && ! hash_equals($this->interpretedNarrativeHash, hash('sha256', trim($this->narrative)))) {
            throw ValidationException::withMessages(['narrative' => 'El relato cambió. Interprétalo de nuevo o registra manualmente.']);
        }

        if (! $this->interpreted && ! $this->manual) {
            throw ValidationException::withMessages(['narrative' => 'Interpreta el relato o elige el registro manual.']);
        }

        $this->validate([
            'type' => ['required', 'in:'.implode(',', self::TYPES)],
            'zoneId' => ['nullable', 'integer', 'exists:zones,id'],
            'occurredDate' => ['required', 'date_format:Y-m-d'],
            'occurredTime' => ['required', 'date_format:H:i'],
            'description' => ['required', 'string', 'max:2000'],
            'selectedStudents' => ['array', 'max:30'],
            'selectedStudents.*' => ['required', 'in:affected,involved'],
        ]);

        $studentIds = array_map('intval', array_keys($this->selectedStudents));
        $authorizedIds = Student::query()->visibleTo(auth()->user())->whereKey($studentIds)->pluck('id')->all();
        if (count($authorizedIds) !== count(array_unique($studentIds))) {
            throw ValidationException::withMessages(['selectedStudents' => 'Revisa el alumnado seleccionado.']);
        }

        DB::transaction(function () use ($studentIds): Incident {
            $reporter = User::query()->lockForUpdate()->findOrFail(auth()->id());
            $witnessReport = null;
            if ($this->witnessReportId !== null) {
                $witnessReport = WitnessReport::query()->lockForUpdate()->findOrFail($this->witnessReportId);
                $this->authorize('review', $witnessReport);
                if ($witnessReport->converted_incident_id !== null
                    || $witnessReport->status === WitnessReportStatus::Dismissed) {
                    throw ValidationException::withMessages(['narrative' => 'Esta comunicación ya no se puede convertir.']);
                }
            }

            $occurredAt = CarbonImmutable::createFromFormat(
                'Y-m-d H:i',
                $this->occurredDate.' '.$this->occurredTime,
                config('app.school_timezone')
            )->utc();
            $existing = $witnessReport === null ? Incident::query()
                ->where('reporter_user_id', $reporter->id)
                ->where('type', $this->type)
                ->where('zone_id', $this->zoneId !== '' ? (int) $this->zoneId : null)
                ->where('note', trim($this->description))
                ->whereBetween('occurred_at', [$occurredAt->subSeconds(10), $occurredAt->addSeconds(10)])
                ->with('students')
                ->get()
                ->first(fn (Incident $candidate): bool => collect($candidate->students->modelKeys())->sort()->values()->all() === collect($studentIds)->sort()->values()->all()) : null;

            if ($existing instanceof Incident) {
                return $existing;
            }

            $incident = Incident::query()->create([
                'reporter_user_id' => $reporter->id,
                'zone_id' => $this->zoneId !== '' ? (int) $this->zoneId : null,
                'type' => $this->type,
                'note' => trim($this->description),
                'occurred_at' => $occurredAt,
            ]);

            $incident->students()->sync(collect($studentIds)->mapWithKeys(fn (int $id): array => [
                $id => ['role' => $this->selectedStudents[$id] ?? IncidentStudentRole::Involved->value],
            ])->all());

            if ($witnessReport instanceof WitnessReport) {
                $witnessReport->forceFill([
                    'converted_incident_id' => $incident->id,
                    'status' => WitnessReportStatus::Reviewed,
                    'reviewed_by' => $reporter->id,
                ])->save();
            }

            return $incident;
        });

        $this->feedback = 'Incidencia registrada.';

        return redirect()->route('students.index');
    }

    public function render(): View
    {
        $this->authorizeTeacher();
        $query = trim($this->studentSearch);
        $students = $query === ''
            ? collect()
            : Student::query()->visibleTo(auth()->user())
                ->where('display_name', 'ilike', '%'.addcslashes($query, '%_\\').'%')
                ->orderBy('display_name')
                ->limit(8)
                ->get(['id', 'display_name', 'group']);
        $selected = Student::query()->visibleTo(auth()->user())
            ->whereKey(array_map('intval', array_keys($this->selectedStudents)))
            ->orderBy('display_name')
            ->get(['id', 'display_name', 'group']);

        return view('livewire.incidents.create', [
            'zones' => Zone::query()->orderBy('name')->get(['id', 'name']),
            'students' => $students,
            'selected' => $selected,
            'typeLabels' => [
                'exclusion' => 'Exclusión',
                'teasing' => 'Burlas',
                'conflict' => 'Conflicto',
                'other' => 'Otra situación',
            ],
            'ambiguousStudents' => Student::query()->visibleTo(auth()->user())
                ->whereKey(collect($this->ambiguousCandidates)->flatten()->unique())
                ->orderBy('display_name')
                ->get(['id', 'display_name', 'group']),
            'demoMode' => (bool) config('services.convive.demo_mode'),
            'canInterpret' => (bool) config('services.convive.demo_mode')
                && $this->witnessReportId === null
                && (bool) config('services.openrouter.enabled')
                && filled(config('services.openrouter.api_key'))
                && ((string) config('services.openrouter.model') === 'openrouter/free'
                    || str_ends_with((string) config('services.openrouter.model'), ':free')),
            'canAnalyzeWitness' => $this->canAnalyzeWitnessReports()
                && (bool) config('services.openrouter.enabled')
                && filled(config('services.openrouter.api_key'))
                && ((string) config('services.openrouter.model') === 'openrouter/free'
                    || str_ends_with((string) config('services.openrouter.model'), ':free')),
        ])->layout('layouts.app.sidebar', ['title' => 'Registrar incidencia']);
    }

    private function loadWitnessReport(int $reportId): void
    {
        $report = WitnessReport::query()->findOrFail($reportId);
        $this->authorize('review', $report);
        abort_if(
            $report->converted_incident_id !== null || $report->status === WitnessReportStatus::Dismissed,
            409
        );

        $this->witnessReportId = $report->id;
        $this->narrative = (string) $report->description;
        $this->description = (string) $report->description;
        $this->type = 'other';
        $this->zoneId = (string) ($report->zone_id ?? '');
        $this->zoneEstimated = false;
        $this->timeEstimated = true;
        $receivedAt = CarbonImmutable::instance($report->created_at)->setTimezone(config('app.school_timezone'));
        $this->occurredDate = $receivedAt->toDateString();
        $this->occurredTime = $receivedAt->format('H:i');

        $this->manual = true;
    }

    private function canAnalyzeWitnessReports(): bool
    {
        return (bool) config('services.openrouter.enabled')
            && (bool) config('services.convive.demo_mode');
    }

    private function authorizeTeacher(): void
    {
        abort_unless(auth()->user() !== null && in_array(auth()->user()->role, [UserRole::Teacher, UserRole::Coordinator], true), 403);
    }
}
