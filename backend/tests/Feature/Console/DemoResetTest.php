<?php

namespace Tests\Feature\Console;

use App\Models\Student\Student;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class DemoResetTest extends TestCase
{
    // Sin RefreshDatabase: migrate:fresh no puede ir dentro de la transacción que abre
    use DatabaseMigrations;

    public function test_it_wipes_what_happened_during_the_demo_and_loads_it_again(): void
    {
        $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();
        $lucas = Student::where('display_name', 'Lucas')->firstOrFail();
        $lucas->helpRequests()->create(['level' => 'urgent', 'status' => 'sent']);

        $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

        $this->assertSame(16, Student::count());
        $this->assertSame(0, $lucas->helpRequests()->whereIn('status', ['sent', 'seen', 'on_the_way'])->count());
    }

    public function test_it_asks_before_wiping(): void
    {
        $this->artisan('demo:reset')
            ->expectsConfirmation('Se borran todos los datos y se carga la demo. ¿Seguro?', 'no')
            ->assertFailed();
    }
}
