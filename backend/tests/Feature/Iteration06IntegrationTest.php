<?php

use App\Enums\UserRole;
use App\Livewire\HelpRequests\Board;
use App\Livewire\Students\Index as StudentsIndex;
use App\Livewire\Students\Show as StudentShow;
use App\Livewire\ZoneAlerts\Simulator as ZoneAlertSimulator;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\Zone\Zone;
use Livewire\Livewire;

function iteration06Zone(string $code = 'patio-pista'): Zone
{
    return Zone::query()->create([
        'code' => $code,
        'name' => 'Patio: pista',
        'type' => 'playground',
    ]);
}

test('NaviLens prototype requires a verified login and renders only a known zone', function () {
    $zone = iteration06Zone();

    $this->get(route('navilens.prototype', ['code' => $zone->code]))
        ->assertRedirect(route('login'));

    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $this->actingAs($teacher)
        ->get(route('navilens.prototype', ['code' => $zone->code]))
        ->assertOk()
        ->assertViewIs('navilens.prototype')
        ->assertViewHas('zone', fn (Zone $viewZone): bool => $viewZone->is($zone))
        ->assertSee('Registrar incidencia')
        ->assertSee('Patio: pista')
        ->assertSee('No disponible en esta demostración.')
        ->assertSee('Datos de la incidencia (vista previa)');
});

test('NaviLens prototype returns 404 for an unknown zone code', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);

    $this->actingAs($teacher)
        ->get(route('navilens.prototype', ['code' => 'zona-inexistente']))
        ->assertNotFound();
});

test('authenticated staff can open the zone alert simulator and the board keeps both alert types distinct', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $zone = iteration06Zone();

    $this->actingAs($teacher)
        ->get(route('zone-alerts.simulator'))
        ->assertOk()
        ->assertSee('Simulador de pulsadores')
        ->assertSee('Solicitar ayuda en');

    Livewire::actingAs($teacher)
        ->test(ZoneAlertSimulator::class)
        ->call('pulse', $zone->id)
        ->assertSee('Aviso creado para el panel. Zona: Patio: pista.');

    Livewire::actingAs($teacher)
        ->test(Board::class)
        ->assertSee('Avisos pendientes')
        ->assertSee('Aviso de zona')
        ->assertSee('Patio: pista');
});

test('authorized student list and detail show coverage-aware risk results', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $student = Student::factory()->create([
        'display_name' => 'Alba',
        'tutor_id' => $teacher->id,
    ]);

    Livewire::actingAs($teacher)
        ->test(StudentsIndex::class)
        ->assertSee('Datos insuficientes')
        ->assertSee('indica que faltan datos para valorar algunas señales');

    Livewire::actingAs($teacher)
        ->test(StudentShow::class, ['studentId' => $student->id])
        ->assertSee('Resumen de atención')
        ->assertSee('Ver explicación y evidencias')
        ->assertSee('no son un diagnóstico.');
});
