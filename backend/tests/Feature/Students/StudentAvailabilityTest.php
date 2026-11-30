<?php

namespace Tests\Feature\Students;

use App\Enums\UserRole;
use App\Livewire\Students\Index;
use App\Livewire\Students\Show;
use App\Models\Student\Student;
use App\Models\User\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinator_sees_bracelet_availability_and_unpaired_student_academic_data(): void
    {
        $this->seed(DemoSeeder::class);
        $coordinator = User::query()->where('role', UserRole::Coordinator)->firstOrFail();
        $dani = Student::query()->where('display_name', 'Dani')->firstOrFail();

        Livewire::actingAs($coordinator)
            ->test(Index::class)
            ->assertSee('Con pulsera')
            ->assertSee('Sin pulsera');

        Livewire::actingAs($coordinator)
            ->test(Show::class, ['studentId' => $dani->id])
            ->assertSee('Sin pulsera')
            ->assertSee('Actividad académica')
            ->assertSee('Sin pulsera: no hay registros de bienestar de esta fuente.');
    }
}
