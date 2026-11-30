<?php

namespace Tests\Concerns;

use App\Models\Device\UseCases\DeviceUseCases;
use App\Models\Student\Student;

trait UsesBracelet
{
    protected function braceletToken(?Student $student = null): string
    {
        return app(DeviceUseCases::class)->register($student ?? Student::factory()->create(), 'Pulsera de prueba');
    }
}
