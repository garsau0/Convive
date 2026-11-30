<?php

namespace Tests\Feature\Aules;

use App\Enums\UserRole;
use App\Livewire\Aules\Overview;
use App\Models\LmsActivity\LmsActivity;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Services\SchoolContext\SchoolContextReadService;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AulesOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_sees_three_context_sections_and_cumulative_latest_activity(): void
    {
        $this->seed(DemoSeeder::class);
        $coordinator = User::query()->where('role', UserRole::Coordinator)->firstOrFail();
        $to = CarbonImmutable::now(config('app.school_timezone'))->subDay()->toDateString();
        $from = CarbonImmutable::parse($to)->subDays(5)->toDateString();

        $latestSnapshots = LmsActivity::query()
            ->whereDate('day', '<=', $to)
            ->orderByDesc('day')
            ->orderByDesc('id')
            ->get()
            ->unique('student_id');
        $expectedSubmitted = $latestSnapshots->sum('assignments_submitted');
        $expectedDue = $latestSnapshots->sum('assignments_due');

        Livewire::actingAs($coordinator)
            ->test(Overview::class)
            ->set('fromDate', $from)
            ->set('toDate', $to)
            ->assertSee('Actividad académica')
            ->assertSee('Asistencia')
            ->assertSee('Convivencia')
            ->assertSee('Datos de demostración')
            ->assertSee('Sin conexión con Aules')
            ->assertSee($expectedSubmitted.' / '.$expectedDue)
            ->assertSee('Las tareas son acumuladas')
            ->set('fromDate', CarbonImmutable::parse($from)->subDays(30)->toDateString())
            ->assertSee($expectedSubmitted.' / '.$expectedDue)
            ->assertDontSee('Lucas')
            ->assertDontSee('instantánea');
    }

    public function test_teacher_aggregate_contains_only_students_in_the_existing_authorized_scope(): void
    {
        $teacher = User::factory()->create(['role' => UserRole::Teacher]);
        $visibleStudent = Student::factory()->create(['tutor_id' => $teacher->id]);
        $hiddenStudent = Student::factory()->create();
        LmsActivity::query()->create([
            'student_id' => $visibleStudent->id,
            'day' => '2026-11-27',
            'synced_at' => '2026-11-27 12:00:00',
            'assignments_due' => 4,
            'assignments_submitted' => 3,
        ]);
        LmsActivity::query()->create([
            'student_id' => $hiddenStudent->id,
            'day' => '2026-11-27',
            'synced_at' => '2026-11-27 12:00:00',
            'assignments_due' => 90,
            'assignments_submitted' => 90,
        ]);

        $service = \Mockery::mock(SchoolContextReadService::class);
        $service->shouldReceive('aggregate')
            ->once()
            ->withArgs(fn ($students): bool => collect($students)->pluck('id')->all() === [$visibleStudent->id])
            ->andReturn($this->unavailableContext());
        $this->app->instance(SchoolContextReadService::class, $service);

        Livewire::actingAs($teacher)
            ->test(Overview::class)
            ->assertSee('3 / 4')
            ->assertSee('Alumnado con datos')
            ->assertSee('1 de 1')
            ->assertDontSee('2 de 2');
    }

    public function test_partial_context_separates_absences_late_arrivals_and_warning_categories(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
        $service = \Mockery::mock(SchoolContextReadService::class);
        $service->shouldReceive('aggregate')
            ->times(3)
            ->andReturn([
                'availability' => 'partial',
                'synthetic' => true,
                'coverage' => [
                    ['from' => '2026-11-24', 'to' => '2026-11-27', 'status' => 'partial', 'description' => 'attendance: partial; fuente synthetic.'],
                    ['from' => '2026-11-24', 'to' => '2026-11-27', 'status' => 'partial', 'description' => 'warnings: partial; fuente synthetic.'],
                ],
                'totals' => [
                    'absences' => 2,
                    'late_arrivals' => 1,
                    'excused' => 1,
                    'unexcused' => 1,
                    'unknown_justification' => 0,
                    'warnings' => 2,
                ],
                'by_group' => [],
                'by_period' => [],
                'by_category' => ['respect' => 1, 'care' => 1],
                'period' => ['from' => '2026-11-24', 'to' => '2026-11-27'],
            ]);
        $this->app->instance(SchoolContextReadService::class, $service);

        Livewire::actingAs($coordinator)
            ->test(Overview::class)
            ->set('fromDate', '2026-11-24')
            ->set('toDate', '2026-11-27')
            ->assertSee('Faltas registradas')
            ->assertSee('Faltas justificadas')
            ->assertSee('Faltas sin justificar')
            ->assertSee('Justificación desconocida')
            ->assertSee('Retrasos')
            ->assertSee('Respeto')
            ->assertSee('Cuidado')
            ->assertSee('la cobertura incompleta no permite concluir')
            ->assertSee('2')
            ->assertSee('1');
    }

    public function test_unavailable_context_is_not_rendered_as_zero_events_and_access_is_preserved(): void
    {
        $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
        $service = \Mockery::mock(SchoolContextReadService::class);
        $service->shouldReceive('aggregate')->once()->andReturn($this->unavailableContext());
        $this->app->instance(SchoolContextReadService::class, $service);

        Livewire::actingAs($coordinator)
            ->test(Overview::class)
            ->assertSee('Sin datos suficientes de asistencia')
            ->assertSee('Sin datos suficientes de amonestaciones')
            ->assertDontSee('Faltas registradas')
            ->assertDontSee('Amonestaciones por comportamiento registradas:');

        auth()->logout();
        $this->get(route('aules.overview'))->assertRedirect(route('login'));
    }

    private function unavailableContext(): array
    {
        return [
            'availability' => 'unavailable',
            'synthetic' => true,
            'coverage' => [],
            'totals' => null,
            'by_group' => [],
            'by_period' => [],
            'by_category' => [],
            'period' => ['from' => '2026-11-20', 'to' => '2026-11-28'],
        ];
    }
}
