<?php

namespace Tests\Feature\Charts;

use App\Enums\UserRole;
use App\Livewire\Students\Show;
use App\Livewire\Zones\Overview;
use App\Models\Student\Student;
use App\Models\User\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_heat_levels_split_the_maximum_in_four_and_keep_zero_apart(): void
    {
        $this->assertSame(0, Overview::heatLevel(0, 8));
        $this->assertSame(1, Overview::heatLevel(1, 8));
        $this->assertSame(2, Overview::heatLevel(4, 8));
        $this->assertSame(4, Overview::heatLevel(8, 8));
        $this->assertSame(0, Overview::heatLevel(3, 0));
    }

    public function test_the_bar_list_prints_every_value_as_text(): void
    {
        $html = $this->blade('<x-chart.bar-list title="Prueba" :rows="$rows" />', [
            'rows' => [
                ['label' => 'Patio', 'value' => 4, 'text' => '4 registros'],
                ['label' => 'Pasillo', 'value' => 1, 'text' => '1 registro'],
            ],
        ]);

        $html->assertSee('Patio')->assertSee('4 registros')->assertSee('1 registro')
            ->assertSee('aria-hidden="true"', false)
            ->assertSee('width: 25%', false);
    }

    public function test_the_bar_list_says_so_when_there_is_no_data(): void
    {
        $this->blade('<x-chart.bar-list title="Vacía" :rows="[]" empty="Nada que mostrar." />')
            ->assertSee('Nada que mostrar.');
    }

    public function test_the_zones_page_shows_the_heat_map_and_the_ranking_with_the_demo_data(): void
    {
        $this->seed(DemoSeeder::class);
        $coordinator = User::query()->where('role', UserRole::Coordinator)->firstOrFail();

        Livewire::actingAs($coordinator)->test(Overview::class)
            ->assertSee('Mapa de calor por franja horaria')
            ->assertSee('Zonas con más registros')
            ->assertSee('Patio: pista trasera');
    }

    public function test_the_student_profile_shows_difficult_answers_per_week(): void
    {
        $this->seed(DemoSeeder::class);
        $coordinator = User::query()->where('role', UserRole::Coordinator)->firstOrFail();
        $lucas = Student::query()->where('display_name', 'Lucas')->firstOrFail();

        Livewire::actingAs($coordinator)->test(Show::class, ['studentId' => $lucas->id])
            ->assertSee('Respuestas difíciles por semana')
            ->assertSee('Semana del');
    }
}
