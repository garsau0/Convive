<?php

use App\Enums\HelpLevel;
use App\Enums\HelpStatus;
use App\Enums\UserRole;
use App\Livewire\Students\Show;
use App\Models\Device\Device;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Student\Student;
use App\Models\User\User;
use Livewire\Livewire;

test('student profile opens on a concise summary with four navigable sections', function () {
    $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
    $student = Student::factory()->create(['display_name' => 'Alumna sin datos']);

    Livewire::actingAs($coordinator)
        ->test(Show::class, ['studentId' => $student->id])
        ->assertSee('Resumen')
        ->assertSee('Bienestar')
        ->assertSee('Aules y asistencia')
        ->assertSee('Historial')
        ->assertSeeHtml('aria-controls="student-wellbeing"')
        ->assertSeeHtml("x-on:click=\"activeTab = 'wellbeing'\"")
        ->assertSee('Datos insuficientes')
        ->assertSee('Estas señales orientan el seguimiento; no son un diagnóstico.')
        ->assertSee('Sin pulsera: no hay registros de bienestar de esta fuente.')
        ->assertSee('Sin datos de Aules; no permite valorar la actividad.')
        ->assertSee('Sin datos suficientes para valorar la asistencia.');
});

test('student profile explains active signals with reasons and evidence periods', function () {
    $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
    $student = Student::factory()->create(['display_name' => 'Alumna con ayuda']);
    Device::query()->create(['student_id' => $student->id, 'name' => 'Pulsera de demostración']);

    foreach (range(1, 2) as $_) {
        HelpRequest::query()->create([
            'student_id' => $student->id,
            'level' => HelpLevel::Uncomfortable,
            'status' => HelpStatus::Resolved,
        ]);
    }

    Livewire::actingAs($coordinator)
        ->test(Show::class, ['studentId' => $student->id])
        ->assertSee('Ha pedido ayuda 2 veces en los últimos 7 días.')
        ->assertSee('Ver explicación y evidencias')
        ->assertSee('Periodo: 7 días.')
        ->assertSee('Evidencias registradas: 2.')
        ->assertSee('Con pulsera');
});

test('student profile history remains available without duplicating event lists', function () {
    $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
    $student = Student::factory()->create();

    Livewire::actingAs($coordinator)
        ->test(Show::class, ['studentId' => $student->id])
        ->assertSee('id="student-history"', false)
        ->assertSee('Hasta 40 registros recientes.')
        ->assertSee('No hay registros disponibles.')
        ->assertDontSee('Registros recientes de contexto')
        ->assertDontSee('Peticiones de ayuda</h2>');
});
