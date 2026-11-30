<?php

use App\Enums\HelpLevel;
use App\Enums\HelpStatus;
use App\Enums\UserRole;
use App\Livewire\Students\Index;
use App\Models\Device\Device;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Student\Student;
use App\Models\User\User;
use Livewire\Livewire;

test('student list filters wristband availability inside the authorized scope', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $paired = Student::factory()->create([
        'display_name' => 'Lia emparejada',
        'tutor_id' => $teacher->id,
    ]);
    Student::factory()->create([
        'display_name' => 'Noa sin dispositivo',
        'tutor_id' => $teacher->id,
    ]);
    Device::query()->create(['student_id' => $paired->id, 'name' => 'Pulsera demo']);

    Livewire::actingAs($teacher)
        ->test(Index::class)
        ->set('wristband', 'with')
        ->assertSee('Lia emparejada')
        ->assertDontSee('Noa sin dispositivo')
        ->assertSee('1 alumno')
        ->set('wristband', 'without')
        ->assertSee('Noa sin dispositivo')
        ->assertDontSee('Lia emparejada')
        ->assertSee('1 alumno');
});

test('student list exposes readable signal filters and only matches active signals', function () {
    $coordinator = User::factory()->create(['role' => UserRole::Coordinator]);
    $student = Student::factory()->create(['display_name' => 'Con peticiones frecuentes']);
    $otherStudent = Student::factory()->create(['display_name' => 'Sin peticiones']);

    foreach (range(1, 2) as $_) {
        HelpRequest::query()->create([
            'student_id' => $student->id,
            'level' => HelpLevel::Uncomfortable,
            'status' => HelpStatus::Resolved,
        ]);
    }

    Livewire::actingAs($coordinator)
        ->test(Index::class)
        ->assertSee('Peticiones de ayuda frecuentes')
        ->set('signalType', 'R3')
        ->assertSee('Con peticiones frecuentes')
        ->assertDontSee('Sin peticiones')
        ->assertSee('1 alumno');
});

test('teacher only sees students within the authorized list scope', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    Student::factory()->create([
        'display_name' => 'Alumno autorizado',
        'tutor_id' => $teacher->id,
    ]);
    Student::factory()->create([
        'display_name' => 'Alumno ajeno',
        'tutor_id' => null,
    ]);

    Livewire::actingAs($teacher)
        ->test(Index::class)
        ->assertSee('Alumno autorizado')
        ->assertDontSee('Alumno ajeno')
        ->assertSee('1 alumno');
});

test('student list orders the complete result set before taking the first page', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);
    Student::factory()->create([
        'display_name' => 'ZZZ al final',
        'tutor_id' => $teacher->id,
    ]);
    foreach (range(1, 12) as $number) {
        Student::factory()->create([
            'display_name' => sprintf('Alumno %02d', $number),
            'tutor_id' => $teacher->id,
        ]);
    }
    Student::factory()->create([
        'display_name' => 'AAA al principio',
        'tutor_id' => $teacher->id,
    ]);

    Livewire::actingAs($teacher)
        ->test(Index::class)
        ->set('sort', 'name')
        ->set('direction', 'asc')
        ->assertSee('AAA al principio')
        ->assertDontSee('ZZZ al final')
        ->assertSee('14 alumnos');
});

test('student list loads and navigates the manual paginator across pages', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);

    foreach (range(1, 13) as $number) {
        Student::factory()->create([
            'display_name' => sprintf('Alumno %02d', $number),
            'tutor_id' => $teacher->id,
        ]);
    }

    $this->actingAs($teacher)
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee('Alumnos')
        ->assertSee('Alumno 01')
        ->assertDontSee('Alumno 13');

    Livewire::actingAs($teacher)
        ->test(Index::class)
        ->assertSee('Alumno 01')
        ->assertDontSee('Alumno 13')
        ->assertSee('13 alumnos')
        ->call('nextPage')
        ->assertSee('Alumno 13')
        ->assertDontSee('Alumno 01')
        ->assertSee('13 alumnos')
        ->call('previousPage')
        ->assertSee('Alumno 01')
        ->assertDontSee('Alumno 13');
});

test('student list resets pagination when filters and ordering change', function () {
    $teacher = User::factory()->create(['role' => UserRole::Teacher]);

    foreach (range(1, 13) as $number) {
        Student::factory()->create([
            'display_name' => sprintf('Alumno %02d', $number),
            'group' => $number === 13 ? 'Grupo B' : 'Grupo A',
            'tutor_id' => $teacher->id,
        ]);
    }

    Livewire::actingAs($teacher)
        ->test(Index::class)
        ->call('nextPage')
        ->assertSee('Alumno 13')
        ->set('group', 'Grupo A')
        ->assertSet('paginators.page', 1)
        ->assertSee('Alumno 01')
        ->assertDontSee('Alumno 13')
        ->assertSee('12 alumnos')
        ->call('nextPage')
        ->set('sort', 'name')
        ->assertSet('paginators.page', 1)
        ->assertSee('Alumno 01')
        ->assertSee('Alumno 12')
        ->assertSee('12 alumnos');
});
