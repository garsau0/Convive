<?php

use App\Enums\UserRole;
use App\Enums\ZoneAlertStatus;
use App\Livewire\HelpRequests\Board;
use App\Livewire\ZoneAlerts\Simulator;
use App\Models\User\User;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\ZoneAlert;
use Livewire\Livewire;

it('allows staff to claim and resolve a zone alert using the shared board actions', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $zone = Zone::query()->create(['code' => 'entrada-demo', 'name' => 'Entrada', 'type' => 'entrance']);
    $alert = ZoneAlert::query()->forceCreate([
        'zone_id' => $zone->id,
        'status' => ZoneAlertStatus::Pending,
        'triggered_at' => now(),
        'source' => 'panel',
    ]);

    Livewire::actingAs($teacher)
        ->test(Board::class)
        ->call('claimZoneAlert', $alert->id)
        ->assertSee('Has confirmado que vas a atender el aviso.')
        ->assertSet('onTheWayNotices.0.status', 'on_the_way')
        ->set("resolutionNotes.zone.{$alert->id}", 'He acudido a la zona.')
        ->call('resolveZoneAlert', $alert->id)
        ->assertSee('Aviso de zona resuelto.');

    expect($alert->fresh()->status)->toBe(ZoneAlertStatus::Resolved)
        ->and($alert->fresh()->resolution_note)->toBe('He acudido a la zona.');
});

it('does not allow a teacher to resolve another staff member’s claimed zone alert', function () {
    $claimant = User::factory()->create(['role' => UserRole::Teacher]);
    $otherTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    $zone = Zone::query()->create(['code' => 'comedor-demo', 'name' => 'Comedor', 'type' => 'canteen']);
    $alert = ZoneAlert::query()->forceCreate([
        'zone_id' => $zone->id,
        'status' => ZoneAlertStatus::OnTheWay,
        'triggered_at' => now()->subMinutes(2),
        'claimed_by' => $claimant->id,
        'claimed_at' => now()->subMinute(),
        'source' => 'panel',
    ]);

    Livewire::actingAs($otherTeacher)
        ->test(Board::class)
        ->call('resolveZoneAlert', $alert->id)
        ->assertForbidden();

    expect($alert->fresh()->status)->toBe(ZoneAlertStatus::OnTheWay);
});

it('labels the authenticated zone simulator as a demo and reports real deduplication outcomes', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $zone = Zone::query()->create(['code' => 'patio-sim-demo', 'name' => 'Patio', 'type' => 'playground']);

    Livewire::actingAs($teacher)
        ->test(Simulator::class)
        ->assertSee('Simulador de pulsadores')
        ->assertSee('Demostración: genera avisos en el panel. No identifica a ningún alumno.')
        ->assertSee('Solicitar ayuda en Patio')
        ->call('pulse', $zone->id)
        ->assertSee('Aviso creado para el panel.')
        ->call('pulse', $zone->id)
        ->assertSee('No se ha creado otro aviso: ya había uno reciente para esta zona.');
});
