<?php

namespace App\Livewire\Aules;

use App\Models\LmsActivity\LmsActivity;
use App\Models\Student\Student;
use App\Models\User\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class Overview extends Component
{
    public ?string $fromDate = '';

    public ?string $toDate = '';

    public ?string $selectedGroup = 'all';

    public function mount(): void
    {
        $today = CarbonImmutable::now(config('app.school_timezone'))->toDateString();
        $this->fromDate = CarbonImmutable::parse($today)->subDays(29)->toDateString();
        $this->toDate = $today;
    }

    public function render(): View
    {
        $this->authorizeAccess();
        $authorizedStudents = $this->visibleStudents(auth()->user())
            ->orderBy('display_name')
            ->get();
        foreach ($authorizedStudents as $student) {
            $this->authorize('view', $student);
        }

        $groups = $authorizedStudents->pluck('group')->filter()->unique()->sort()->values();
        $view = view('livewire.aules.overview', ['groups' => $groups])
            ->layout('layouts.app.sidebar', ['title' => 'Aules']);
        $filtersValid = $this->validateFilters($groups);
        $view->with('filtersValid', $filtersValid);
        if (! $filtersValid) {
            return $view;
        }

        $from = CarbonImmutable::parse($this->fromDate, config('app.school_timezone'))->startOfDay();
        $to = CarbonImmutable::parse($this->toDate, config('app.school_timezone'))->endOfDay();
        $students = $this->selectedGroup === 'all'
            ? $authorizedStudents
            : $authorizedStudents->where('group', $this->selectedGroup)->values();

        $snapshots = LmsActivity::query()
            ->whereIn('student_id', $students->pluck('id')->all())
            ->whereDate('day', '<=', $to->toDateString())
            ->orderByDesc('day')
            ->orderByDesc('id')
            ->get()
            ->unique('student_id')
            ->values();
        $snapshotMetrics = $this->snapshotMetrics($students, $snapshots);
        $context = $this->contextAggregate($students, $from, $to);

        return $view->with([
            'selectedGroup' => $this->selectedGroup,
            'dateFrom' => $this->fromDate,
            'dateTo' => $this->toDate,
            'snapshotMetrics' => $snapshotMetrics,
            'context' => $context,
            'taskRows' => $this->taskRows($snapshotMetrics),
            'attendanceRows' => $this->attendanceRows($context['totals'] ?? []),
            'warningRows' => $this->warningRows($context['by_category'] ?? []),
            'schoolTimezone' => config('app.school_timezone'),
        ]);
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ($user->isCoordinator() || $user->role->value === 'teacher'), 403);
    }

    private function validateFilters(Collection $groups): bool
    {
        $errors = Validator::make([
            'fromDate' => $this->fromDate,
            'toDate' => $this->toDate,
            'selectedGroup' => $this->selectedGroup,
        ], [
            'fromDate' => ['bail', 'required', 'date_format:Y-m-d', 'date'],
            'toDate' => ['bail', 'required', 'date_format:Y-m-d', 'date'],
            'selectedGroup' => ['required', 'string', 'max:120'],
        ], [
            'fromDate.*' => 'Indica una fecha inicial válida.',
            'toDate.*' => 'Indica una fecha final válida.',
            'selectedGroup.*' => 'Elige un grupo disponible.',
        ])->errors();

        if (! $errors->hasAny(['fromDate', 'toDate']) && $this->fromDate > $this->toDate) {
            $errors->add('toDate', 'La fecha final debe ser igual o posterior a la inicial.');
        }
        if (! $errors->has('selectedGroup') && $this->selectedGroup !== 'all' && ! $groups->containsStrict($this->selectedGroup)) {
            $errors->add('selectedGroup', 'Elige un grupo disponible.');
        }

        $this->setErrorBag($errors);

        return $errors->isEmpty();
    }

    /**
     * @param  Collection<int, Student>  $students
     */
    private function snapshotMetrics(Collection $students, Collection $snapshots): array
    {
        $due = $snapshots->sum(fn (LmsActivity $snapshot): int => (int) ($snapshot->assignments_due ?? 0));
        $submitted = $snapshots->sum(fn (LmsActivity $snapshot): int => (int) ($snapshot->assignments_submitted ?? 0));
        $grades = $snapshots->pluck('grade_percent')->filter(fn ($grade): bool => $grade !== null)->map(fn ($grade): float => (float) $grade);
        $snapshotStudentIds = $snapshots->pluck('student_id')->all();
        $byGroup = $students->groupBy(fn (Student $student): string => $student->group ?: 'Sin grupo')->map(function (Collection $members, string $group) use ($snapshotStudentIds): array {
            $withSnapshot = $members->filter(fn (Student $student): bool => in_array($student->id, $snapshotStudentIds, true))->count();

            return ['group' => $group, 'visible' => $members->count(), 'with_snapshot' => $withSnapshot, 'without_snapshot' => $members->count() - $withSnapshot];
        })->values()->all();

        return [
            'student_count' => $students->count(),
            'with_snapshot' => $snapshots->count(),
            'without_snapshot' => max(0, $students->count() - $snapshots->count()),
            'by_group' => $byGroup,
            'latest_day' => $snapshots->max('day'),
            'assignment_due' => $snapshots->isNotEmpty() && $snapshots->every(fn (LmsActivity $snapshot): bool => $snapshot->assignments_due !== null) ? $due : null,
            'assignment_submitted' => $snapshots->isNotEmpty() && $snapshots->every(fn (LmsActivity $snapshot): bool => $snapshot->assignments_submitted !== null) ? $submitted : null,
            'average_grade' => $grades->isNotEmpty() ? round($grades->avg(), 1) : null,
            'grade_count' => $grades->count(),
        ];
    }

    private function contextAggregate(Collection $students, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $unavailable = [
            'availability' => 'unavailable',
            'synthetic' => false,
            'coverage' => [],
            'totals' => null,
            'by_group' => [],
            'by_period' => [],
            'by_category' => [],
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
        ];

        $service = 'App\\Services\\SchoolContext\\SchoolContextReadService';
        if (! class_exists($service)) {
            return $unavailable;
        }

        $result = app($service)->aggregate($students, $from, $to);
        $result['by_group'] = collect($result['by_group'] ?? [])->map(fn (array $counts, string $group): array => ['group' => $group, ...$counts])->values()->all();

        return $result;
    }

    /**
     * @return Builder<Student>
     */
    private function visibleStudents(User $user): Builder
    {
        return Student::query()->visibleTo($user);
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return list<array{label: string, value: int, text: string}>
     */
    private function taskRows(array $metrics): array
    {
        if ($metrics['assignment_submitted'] === null || ! $metrics['assignment_due']) {
            return [];
        }

        return [[
            'label' => 'Entregadas',
            'value' => (int) $metrics['assignment_submitted'],
            'text' => "{$metrics['assignment_submitted']} de {$metrics['assignment_due']}",
        ]];
    }

    /**
     * @param  array<string, int>  $totals
     * @return list<array{label: string, value: int, text: string}>
     */
    private function attendanceRows(array $totals): array
    {
        $labels = [
            'excused' => 'Faltas justificadas',
            'unexcused' => 'Faltas sin justificar',
            'unknown_justification' => 'Justificación desconocida',
            'late_arrivals' => 'Retrasos',
        ];

        return $this->countRows($labels, $totals);
    }

    /**
     * @param  array<string, int>  $byCategory
     * @return list<array{label: string, value: int, text: string}>
     */
    private function warningRows(array $byCategory): array
    {
        $labels = ['respect' => 'Respeto', 'coexistence' => 'Convivencia', 'care' => 'Cuidado'];

        return $this->countRows($labels, $byCategory);
    }

    /**
     * @param  array<string, string>  $labels
     * @param  array<string, int>  $counts
     * @return list<array{label: string, value: int, text: string}>
     */
    private function countRows(array $labels, array $counts): array
    {
        $rows = [];

        foreach ($labels as $key => $label) {
            $value = (int) ($counts[$key] ?? 0);
            $rows[] = ['label' => $label, 'value' => $value, 'text' => (string) $value];
        }

        return $rows;
    }
}
