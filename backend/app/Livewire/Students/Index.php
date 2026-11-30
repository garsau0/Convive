<?php

namespace App\Livewire\Students;

use App\Models\Student\Student;
use App\Services\RiskSignals\RiskSignalsService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    private const ATTENTION_ORDER = ['priority' => 0, 'watch' => 1, 'none' => 2];

    use WithPagination;

    public string $search = '';

    public string $group = '';

    public string $wristband = '';

    public string $attention = '';

    public string $signalType = '';

    public string $sort = 'attention';

    public string $direction = 'asc';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedGroup(): void
    {
        $this->resetPage();
    }

    public function updatedWristband(): void
    {
        $this->resetPage();
    }

    public function updatedAttention(): void
    {
        $this->resetPage();
    }

    public function updatedSignalType(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function updatedDirection(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $students = $this->authorizedStudents()
            ->withCount('devices')
            ->when(trim($this->search) !== '', fn (Builder $query): Builder => $query->where('display_name', 'like', $this->searchPattern()))
            ->when($this->group !== '', fn (Builder $query): Builder => $query->where('group', $this->group))
            ->when($this->wristband === 'with', fn (Builder $query): Builder => $query->has('devices'))
            ->when($this->wristband === 'without', fn (Builder $query): Builder => $query->doesntHave('devices'))
            ->orderBy('id')
            ->get();
        $riskSignals = app(RiskSignalsService::class)->evaluateMany($students);
        $rows = $students->filter(fn (Student $student): bool => $this->matchesSignals($riskSignals[$student->id]))
            ->map(fn (Student $student): array => ['student' => $student, 'signals' => $riskSignals[$student->id]]);

        $rows = $this->sortRows($rows);
        $page = max(1, $this->getPage());
        $perPage = 12;
        $paginatedRows = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'page']
        );

        return view('livewire.students.index', [
            'rows' => $paginatedRows,
            'groups' => $this->authorizedStudents()->distinct()->orderBy('group')->pluck('group'),
            'signalLabels' => $this->signalLabels(),
        ])->layout('layouts.app.sidebar', ['title' => 'Alumnado']);
    }

    /**
     * @return array<string, string>
     */
    private function signalLabels(): array
    {
        return [
            'R1' => 'Malestar después del recreo',
            'R2' => 'Cambio en el bienestar',
            'R3' => 'Peticiones de ayuda frecuentes',
            'R4' => 'Incidencias repetidas',
            'R5' => 'Interrupción de respuestas',
            'R6' => 'Respuestas repetidas «No lo sé»',
            'R7' => 'Cambio en accesos a Aules',
            'R8' => 'Cambio en tareas o calificaciones',
        ];
    }

    private function matchesSignals(mixed $signals): bool
    {
        if ($this->attention !== '' && $signals->level->value !== $this->attention) {
            return false;
        }

        return $this->signalType === ''
            || ($signals->rules[$this->signalType] ?? null)?->status->value === 'active';
    }

    /**
     * @param  Collection<int, array{student: Student, signals: mixed}>  $rows
     * @return Collection<int, array{student: Student, signals: mixed}>
     */
    private function sortRows(Collection $rows): Collection
    {
        return $rows->sort($this->compareRows(...))->values();
    }

    /**
     * @param  array{student: Student, signals: mixed}  $left
     * @param  array{student: Student, signals: mixed}  $right
     */
    private function compareRows(array $left, array $right): int
    {
        $comparison = $this->sortValue($left) <=> $this->sortValue($right);

        if ($comparison === 0) {
            $comparison = mb_strtolower($left['student']->display_name) <=> mb_strtolower($right['student']->display_name);
        }

        if ($comparison === 0) {
            $comparison = $left['student']->id <=> $right['student']->id;
        }

        return $this->direction === 'desc' ? -$comparison : $comparison;
    }

    /**
     * @param  array{student: Student, signals: mixed}  $row
     */
    private function sortValue(array $row): string|int
    {
        $sort = in_array($this->sort, ['name', 'group', 'attention'], true) ? $this->sort : 'attention';

        return match ($sort) {
            'name' => mb_strtolower($row['student']->display_name),
            'group' => mb_strtolower($row['student']->group ?? ''),
            default => self::ATTENTION_ORDER[$row['signals']->level->value] ?? 3,
        };
    }

    // Busca el texto tal cual: % y _ no actúan como comodines
    private function searchPattern(): string
    {
        return '%'.addcslashes(trim($this->search), '%_\\').'%';
    }

    private function authorizedStudents(): Builder
    {
        return Student::query()->visibleTo(auth()->user());
    }
}
