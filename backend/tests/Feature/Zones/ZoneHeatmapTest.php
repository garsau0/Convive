<?php

use App\Enums\UserRole;
use App\Livewire\Zones\Overview;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Incident\Incident;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\ZoneAlert;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function zoneHeatmapZone(string $name, string $code, string $type = 'classroom'): Zone
{
    return Zone::query()->create(['name' => $name, 'code' => $code, 'type' => $type]);
}

function zoneHeatmapDate(int $hour = 9, int $minute = 20): CarbonImmutable
{
    return CarbonImmutable::now(config('app.school_timezone'))->setTime($hour, $minute)->utc();
}

function zoneHeatmapTestUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

function createZoneAlert(Zone $zone, CarbonImmutable $at): void
{
    ZoneAlert::query()->forceCreate([
        'zone_id' => $zone->id,
        'status' => 'pending',
        'triggered_at' => $at,
        'source' => 'panel',
    ]);
}

function createZoneIncident(User $reporter, Zone $zone, CarbonImmutable $at, ?Student $student = null): void
{
    $incident = Incident::query()->create([
        'reporter_user_id' => $reporter->id,
        'zone_id' => $zone->id,
        'type' => 'conflict',
        'occurred_at' => $at,
    ]);
    if ($student !== null) {
        $incident->students()->attach($student->id, ['role' => 'affected']);
    }
}

test('only zone alerts and explicitly located incidents feed the map and visible table', function () {
    $coordinator = zoneHeatmapTestUser(UserRole::Coordinator);
    $zone = zoneHeatmapZone('Aula de muestra', 'aula-muestra');
    $emptyZone = zoneHeatmapZone('Patio sin registros', 'patio-vacio', 'playground');
    $student = Student::factory()->create(['group' => '1º B']);
    $at = zoneHeatmapDate();

    HelpRequest::query()->forceCreate([
        'student_id' => $student->id,
        'level' => 'urgent',
        'status' => 'sent',
        'source' => 'button',
        'zone_id' => $zone->id,
        'created_at' => $at,
        'updated_at' => $at,
    ]);
    createZoneIncident($coordinator, $zone, $at, $student);
    Incident::query()->create([
        'reporter_user_id' => $coordinator->id,
        'zone_id' => null,
        'type' => 'conflict',
        'occurred_at' => $at,
    ]);
    createZoneAlert($zone, $at);
    WitnessReport::query()->forceCreate([
        'zone_id' => $zone->id,
        'what' => 'conflict',
        'when_label' => 'En el recreo',
        'description' => 'Aviso sintético de prueba.',
        'status' => 'new',
        'created_at' => $at,
        'updated_at' => $at,
    ]);

    $this->actingAs($coordinator)->get(route('zones.index'))->assertOk();
    $component = Livewire::actingAs($coordinator)->test(Overview::class)
        ->set('fromDate', $at->toDateString())
        ->set('toDate', $at->toDateString());
    $mapZones = collect($component->viewData('mapData'))->keyBy('id');
    $bucket = $mapZones[$zone->id]['buckets'][9];

    expect($mapZones)->toHaveCount(2)
        ->and($mapZones[$emptyZone->id]['buckets'][9]['total'])->toBe(0)
        ->and($bucket)->toBe(['incident' => 1, 'zone_alert' => 1, 'total' => 2])
        ->and($component->viewData('outsideCounts')['incident'])->toBe(1);

    $component->assertSee('Concentración de avisos e incidencias por zona y hora')
        ->assertSee('Plano esquemático de demostración')
        ->assertSee('Mapa de calor por franja horaria')
        ->assertSee('Zonas con más registros')
        ->assertSee('Aula de muestra')
        ->assertSee('Patio sin registros')
        ->assertSee('Pulsadores de zona')
        ->assertSee('Incidencias docentes')
        ->assertSee('Saltar a la tabla de datos')
        ->assertSee('El color indica registros, no riesgo.')
        ->assertSeeHtml('role="img"')
        ->assertSeeHtml('<th scope="row">Aula de muestra</th>')
        ->assertSeeHtml('<caption')
        ->assertDontSee('aula-muestra')
        ->assertDontSee('ID '.$zone->id)
        ->assertDontSee('Aviso sintético de prueba.')
        ->assertDontSee('Peticiones de ayuda');
});

test('date and source filters share the same inclusive-hour buckets and 15:00 is excluded', function () {
    $coordinator = zoneHeatmapTestUser(UserRole::Coordinator);
    $zone = zoneHeatmapZone('Pasillo principal', 'pasillo-principal', 'corridor');
    $insideStart = zoneHeatmapDate(8, 0);
    $insideEnd = zoneHeatmapDate(14, 59);
    $outsideEnd = zoneHeatmapDate(15, 0);
    createZoneAlert($zone, $insideStart);
    createZoneAlert($zone, $insideEnd);
    createZoneAlert($zone, $outsideEnd);
    createZoneIncident($coordinator, $zone, $insideEnd);

    $component = Livewire::actingAs($coordinator)->test(Overview::class)
        ->set('fromDate', $insideStart->toDateString())
        ->set('toDate', $insideStart->toDateString());
    $zoneData = collect($component->viewData('mapData'))->firstWhere('id', $zone->id);
    expect($zoneData['buckets'][8])->toBe(['incident' => 0, 'zone_alert' => 1, 'total' => 1])
        ->and($zoneData['buckets'][14])->toBe(['incident' => 1, 'zone_alert' => 1, 'total' => 2])
        ->and($component->viewData('outsideCounts'))->toBe(['incident' => 0, 'zone_alert' => 1]);

    $zoneData = collect($component->set('source', 'incident')->viewData('mapData'))->firstWhere('id', $zone->id);
    expect($zoneData['buckets'][8]['total'])->toBe(0)
        ->and($zoneData['buckets'][14])->toBe(['incident' => 1, 'zone_alert' => 0, 'total' => 1]);

    $component->set('source', 'zone_alert');
    $zoneData = collect($component->viewData('mapData'))->firstWhere('id', $zone->id);
    expect($zoneData['buckets'][14])->toBe(['incident' => 0, 'zone_alert' => 1, 'total' => 1]);
});

test('date bounds use local school days and exclude records outside the chosen dates', function () {
    $coordinator = zoneHeatmapTestUser(UserRole::Coordinator);
    $zone = zoneHeatmapZone('Entrada', 'entrada', 'entrance');
    $day = CarbonImmutable::now(config('app.school_timezone'))->subDay()->toDateString();
    $before = CarbonImmutable::parse($day, config('app.school_timezone'))->subDay()->setTime(9, 0)->utc();
    $start = CarbonImmutable::parse($day, config('app.school_timezone'))->setTime(9, 0)->utc();
    $nextDay = CarbonImmutable::parse($day, config('app.school_timezone'))->addDay()->setTime(9, 0)->utc();
    createZoneAlert($zone, $before);
    createZoneAlert($zone, $start);
    createZoneAlert($zone, $nextDay);

    $component = Livewire::actingAs($coordinator)->test(Overview::class)
        ->set('fromDate', $day)
        ->set('toDate', $day);
    $zoneData = collect($component->viewData('mapData'))->firstWhere('id', $zone->id);
    expect(array_sum(array_column($zoneData['buckets'], 'total')))->toBe(1);
});

test('teachers retain incident student scope and cannot select groups to include unrelated records', function () {
    $teacher = zoneHeatmapTestUser(UserRole::Teacher);
    $otherTeacher = zoneHeatmapTestUser(UserRole::Teacher);
    $zone = zoneHeatmapZone('Aula autorizada', 'aula-autorizada');
    $student = Student::factory()->create(['tutor_id' => $teacher->id]);
    $unrelatedStudent = Student::factory()->create(['tutor_id' => $otherTeacher->id]);
    $at = zoneHeatmapDate();
    createZoneIncident($teacher, $zone, $at, $student);
    createZoneIncident($teacher, $zone, $at, $unrelatedStudent);
    createZoneAlert($zone, $at);

    $component = Livewire::actingAs($teacher)->test(Overview::class)
        ->set('fromDate', $at->toDateString())
        ->set('toDate', $at->toDateString());
    $zoneData = collect($component->viewData('mapData'))->firstWhere('id', $zone->id);
    expect($zoneData['buckets'][9])->toBe(['incident' => 1, 'zone_alert' => 1, 'total' => 2]);

    $component->assertDontSee('zone-group')->assertDontSee('Grupo');
});

test('zone map requires an authenticated staff account', function () {
    Livewire::test(Overview::class)->assertForbidden();
});
