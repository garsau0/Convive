<?php

use App\Enums\UserRole;
use App\Enums\WitnessReportStatus;
use App\Livewire\WitnessReports\Inbox;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use Livewire\Livewire;

it('restricts the witness inbox and review actions to coordinators', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $report = WitnessReport::query()->forceCreate([
        'what' => 'observed_conflict',
        'when_label' => 'Después del recreo',
        'description' => 'Relato inventado para la prueba.',
        'status' => WitnessReportStatus::New,
    ]);

    Livewire::actingAs($teacher)
        ->test(Inbox::class)
        ->assertForbidden();

    expect($report->fresh()->status)->toBe(WitnessReportStatus::New);
});

it('lets coordination review an anonymous report without presenting review as confirmation', function () {
    $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
    $report = WitnessReport::query()->forceCreate([
        'what' => 'observed_conflict',
        'when_label' => 'Después del recreo',
        'description' => 'Relato inventado para la prueba.',
        'status' => WitnessReportStatus::New,
    ]);

    Livewire::actingAs($coordinator)
        ->test(Inbox::class)
        ->assertSee('Comunicaciones anónimas por revisar.')
        ->assertSee('Sin verificar. Revisar no confirma el relato.')
        ->assertSee('Relato inventado para la prueba.')
        ->assertSee('Momento comunicado')
        ->assertSee('Recibido')
        ->assertSee('Comunicación anónima.')
        ->call('setStatus', $report->id, WitnessReportStatus::Reviewed->value)
        ->assertSee('Aviso marcado como revisado.')
        ->set('statusFilter', WitnessReportStatus::Reviewed->value)
        ->assertSee('Revisado')
        ->assertDontSee('Marcar como revisado')
        ->assertDontSee('Descartar');

    expect($report->fresh()->status)->toBe(WitnessReportStatus::Reviewed)
        ->and($report->fresh()->reviewed_by)->toBe($coordinator->id);
});

it('allows coordination to dismiss a report without implying it was false', function () {
    $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
    $report = WitnessReport::query()->forceCreate([
        'what' => 'observed_conflict',
        'status' => WitnessReportStatus::New,
    ]);

    Livewire::actingAs($coordinator)
        ->test(Inbox::class)
        ->call('setStatus', $report->id, WitnessReportStatus::Dismissed->value)
        ->assertSee('Aviso descartado.')
        ->set('statusFilter', WitnessReportStatus::Dismissed->value)
        ->assertSee('Descartado')
        ->assertDontSee('Falso');

    expect($report->fresh()->status)->toBe(WitnessReportStatus::Dismissed);
});
