<?php

namespace App\Models\Device\UseCases;

use App\Models\Device\Device;
use App\Models\Student\Student;
use Laravel\Sanctum\PersonalAccessToken;

class DeviceUseCases
{
    public const TOKEN_ABILITY = 'student';

    /**
     * Da de alta la pulsera y devuelve su token en claro.
     */
    public function register(Student $student, string $deviceName): string
    {
        $newToken = $student->createToken($deviceName, [self::TOKEN_ABILITY]);

        Device::create([
            'student_id' => $student->id,
            'personal_access_token_id' => $newToken->accessToken->id,
            'name' => $deviceName,
        ]);

        return $newToken->plainTextToken;
    }

    public function unpair(PersonalAccessToken $token): void
    {
        $token->delete();
    }
}
