<?php

use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use App\Enums\HelpStatus;
use App\Enums\UserRole;
use App\Enums\ZoneAlertStatus;
use App\Livewire\HelpRequests\Board;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\ZoneAlert;
use Livewire\Livewire;

it('shows individual and zone alerts in the same active queue without inventing urgency', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $zone = Zone::query()->create(['code' => 'patio-demo', 'name' => 'Patio', 'type' => 'playground']);
    $student = Student::factory()->create(['display_name' => 'Estudiante demo', 'group' => '1º A']);
    $student->helpRequests()->create([
        'level' => HelpLevel::Urgent,
        'status' => HelpStatus::Sent,
        'source' => HelpSource::Button,
        'zone_id' => $zone->id,
    ]);
    ZoneAlert::query()->forceCreate([
        'zone_id' => $zone->id,
        'status' => ZoneAlertStatus::Pending,
        'triggered_at' => now()->subMinute(),
        'source' => 'panel',
    ]);

    Livewire::actingAs($teacher)
        ->test(Board::class)
        ->assertSee('Estudiante demo')
        ->assertSee('Pulsador de zona')
        ->assertSee('Necesito ayuda ya')
        ->assertSee('Ubicación no confirmada')
        ->assertSee('zona asociada: Patio')
        ->assertSee('Pendientes');
});
