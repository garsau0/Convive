<?php

use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use App\Enums\HelpStatus;
use App\Enums\UserRole;
use App\Enums\ZoneType;
use App\Livewire\HelpRequests\Board;
use App\Models\Device\UseCases\DeviceUseCases;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\Zone\Zone;
use Livewire\Livewire;

function createBoardHelpRequest(
    Student $student,
    HelpLevel $level = HelpLevel::Scared,
    HelpStatus $status = HelpStatus::Sent,
    array $attributes = [],
): HelpRequest {
    return $student->helpRequests()->create(array_merge([
        'level' => $level,
        'status' => $status,
        'source' => HelpSource::Button,
    ], $attributes));
}

test('the board shows open requests ordered by urgency without inventing a zone', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $this->actingAs($teacher);

    $uncomfortableStudent = Student::factory()->create(['display_name' => 'Alba', 'group' => '1º A']);
    $scaredStudent = Student::factory()->create(['display_name' => 'Bruno', 'group' => '1º B']);
    $urgentStudent = Student::factory()->create(['display_name' => 'Carla', 'group' => '2º A']);
    $cancelledStudent = Student::factory()->create(['display_name' => 'Dani']);
    $zone = Zone::create(['code' => 'patio', 'name' => 'Patio', 'type' => ZoneType::Playground]);

    createBoardHelpRequest($uncomfortableStudent, HelpLevel::Uncomfortable);
    createBoardHelpRequest($scaredStudent, HelpLevel::Scared);
    createBoardHelpRequest($urgentStudent, HelpLevel::Urgent, attributes: ['zone_id' => $zone->id]);
    createBoardHelpRequest($cancelledStudent, status: HelpStatus::Cancelled);

    Livewire::test(Board::class)
        ->assertSeeInOrder(['Carla', 'Necesito ayuda ya', 'Bruno', 'Tengo miedo', 'Alba', 'No estoy a gusto'])
        ->assertSee('Grupo: 2º A')
        ->assertSee('Patio')
        ->assertSee('Ubicación no confirmada')
        ->assertDontSee('Dani')
        ->assertSee('Voy yo');
});

test('the board has clear empty states when there are no requests', function () {
    Livewire::actingAs(User::factory()->create(['role' => UserRole::Teacher]))
        ->test(Board::class)
        ->assertSee('No hay avisos pendientes.')
        ->assertSee('No hay avisos en camino.');
});

test('a teacher claims an open request once and the board reports a competing claim', function () {
    $firstTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    $secondTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    $student = Student::factory()->create();
    $request = createBoardHelpRequest($student);

    Livewire::actingAs($firstTeacher)
        ->test(Board::class)
        ->call('claim', $request->id);

    $request->refresh();
    expect($request->status)->toBe(HelpStatus::OnTheWay)
        ->and($request->responder_user_id)->toBe($firstTeacher->id)
        ->and($request->seen_at)->not->toBeNull()
        ->and($request->on_the_way_at)->not->toBeNull();

    Livewire::actingAs($secondTeacher)
        ->test(Board::class)
        ->call('claim', $request->id)
        ->assertSee('Este aviso ya lo ha atendido otro profesor.');

    expect($request->fresh()->responder_user_id)->toBe($firstTeacher->id);
});

test('new urgent requests are announced even when normal notices are muted', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $board = Livewire::actingAs($teacher)->test(Board::class)->set('muted', true);

    createBoardHelpRequest(Student::factory()->create(['display_name' => 'Leo']), HelpLevel::Uncomfortable);
    createBoardHelpRequest(Student::factory()->create(['display_name' => 'Nora']), HelpLevel::Urgent);

    $board->call('refreshBoard')
        ->assertSet('announcement', '')
        ->assertSet('urgentAnnouncement', 'Aviso urgente nuevo: Nora.');
});

test('an open request escalated to urgent is announced only once', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $request = createBoardHelpRequest(Student::factory()->create(['display_name' => 'Nora']));
    $board = Livewire::actingAs($teacher)->test(Board::class)->set('muted', true);

    $request->update(['level' => HelpLevel::Urgent]);
    $board->call('refreshBoard')
        ->assertSet('urgentAnnouncement', 'Aviso urgente nuevo: Nora.');

    $board->call('refreshBoard')
        ->assertSet('urgentAnnouncement', 'Aviso urgente nuevo: Nora.');
});

test('a request created through the bracelet API appears in the board on refresh', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $student = Student::factory()->create(['display_name' => 'Lucas']);
    $token = app(DeviceUseCases::class)->register($student, 'Pulsera de prueba');

    $board = Livewire::actingAs($teacher)->test(Board::class);

    $this->withToken($token)
        ->postJson('/api/v1/help-requests', [
            'level' => 'urgent',
            'source' => 'button',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'sent');

    $this->app['auth']->forgetGuards();
    $this->actingAs($teacher);

    $board->call('refreshBoard')
        ->assertSee('Lucas')
        ->assertSee('Necesito ayuda ya')
        ->assertSet('urgentAnnouncement', 'Aviso urgente nuevo: Lucas.');
});

test('only the assigned teacher can resolve a request and undo is guarded by its current version', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $student = Student::factory()->create();
    $request = createBoardHelpRequest($student);

    $board = Livewire::actingAs($teacher)->test(Board::class)->call('claim', $request->id);

    $board->set("resolutionNotes.{$request->id}", 'He hablado con el alumno.')
        ->call('resolve', $request->id)
        ->assertSee('Aviso resuelto.')
        ->assertSee('Deshacer')
        ->assertSeeHtml('aria-label="Deshacer la resolución del aviso"');

    $request->refresh();
    expect($request->status)->toBe(HelpStatus::Resolved)
        ->and($request->resolution_note)->toBe('He hablado con el alumno.')
        ->and($request->resolved_at)->not->toBeNull();

    $board->call('undoResolution');

    expect($request->fresh()->status)->toBe(HelpStatus::OnTheWay)
        ->and($request->fresh()->resolution_note)->toBeNull()
        ->and($request->fresh()->resolved_at)->toBeNull();
});

test('resolution requires a short note', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $request = createBoardHelpRequest(Student::factory()->create());

    Livewire::actingAs($teacher)
        ->test(Board::class)
        ->call('claim', $request->id)
        ->call('resolve', $request->id)
        ->assertHasErrors(["resolutionNotes.{$request->id}" => 'required']);

    expect($request->fresh()->status)->toBe(HelpStatus::OnTheWay);
});

test('undo cannot create a second open request for the same student', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $student = Student::factory()->create();
    $request = createBoardHelpRequest($student);
    $board = Livewire::actingAs($teacher)->test(Board::class)
        ->call('claim', $request->id)
        ->set("resolutionNotes.{$request->id}", 'Atendido.')
        ->call('resolve', $request->id);
    createBoardHelpRequest($student, status: HelpStatus::Sent);

    $board->call('undoResolution')
        ->assertSee('No se pudo deshacer.');

    expect($request->fresh()->status)->toBe(HelpStatus::Resolved);
});

test('undo does not overwrite a resolution that changed afterwards', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $student = Student::factory()->create();
    $request = createBoardHelpRequest($student);
    $board = Livewire::actingAs($teacher)->test(Board::class)
        ->call('claim', $request->id)
        ->set("resolutionNotes.{$request->id}", 'Nota inicial.')
        ->call('resolve', $request->id);

    $request->refresh()->update(['resolution_note' => 'Nota actualizada después.']);
    $board->call('undoResolution')
        ->assertSee('No se pudo deshacer.');

    expect($request->fresh()->status)->toBe(HelpStatus::Resolved)
        ->and($request->fresh()->resolution_note)->toBe('Nota actualizada después.');
});

test('teachers do not see the resolved history and only the assigned teacher sees resolution controls', function () {
    $assignedTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    $otherTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
    $student = Student::factory()->create(['display_name' => 'Inés']);
    $request = createBoardHelpRequest($student, status: HelpStatus::OnTheWay, attributes: [
        'responder_user_id' => $assignedTeacher->id,
        'on_the_way_at' => now(),
    ]);
    $resolved = createBoardHelpRequest(Student::factory()->create(['display_name' => 'Marta']), status: HelpStatus::Resolved, attributes: [
        'responder_user_id' => $assignedTeacher->id,
        'resolved_at' => now(),
    ]);

    Livewire::actingAs($otherTeacher)
        ->test(Board::class)
        ->assertSee('Inés')
        ->assertDontSee('Nota de resolución')
        ->assertDontSee('Marta');

    Livewire::actingAs($assignedTeacher)
        ->test(Board::class)
        ->assertSee('Nota de resolución');

    Livewire::actingAs($coordinator)
        ->test(Board::class)
        ->assertSee('Resueltos hoy')
        ->assertSee('Marta');
});
