<?php

namespace App\Models\PairingCode\UseCases;

use App\Models\Common\KeyedHash;
use App\Models\Device\UseCases\DeviceUseCases;
use App\Models\PairingCode\PairingCode;
use App\Models\Student\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PairingCodeUseCases
{
    private const MAX_GENERATION_ATTEMPTS = 10;

    public function __construct(private DeviceUseCases $devices) {}

    /**
     * Crea un código de 6 cifras para la tarjeta del alumno y lo devuelve en claro. Es la única
     * vez que se ve: en la base de datos solo queda su hash.
     */
    public function issue(Student $student, bool $reusable = false, ?string $fixedCode = null): string
    {
        $code = $fixedCode ?? $this->generateFreeCode();

        PairingCode::create([
            'student_id' => $student->id,
            'code_hash' => KeyedHash::of($code),
            'reusable' => $reusable,
            'expires_at' => now()->addDays(config('pairing.code_ttl_days')),
        ]);

        return $code;
    }

    /**
     * @return array{token: string, student: Student}
     */
    public function pair(string $code, string $deviceName): array
    {
        return DB::transaction(fn (): array => $this->pairInTransaction($code, $deviceName));
    }

    /**
     * @return array{token: string, student: Student}
     */
    private function pairInTransaction(string $code, string $deviceName): array
    {
        $pairingCode = $this->findUsableCode($code);

        if (! $this->staysUsable($pairingCode)) {
            $pairingCode->update(['used_at' => now()]);
        }

        $student = $pairingCode->student;

        return [
            'token' => $this->devices->register($student, $deviceName),
            'student' => $student,
        ];
    }

    // El mismo mensaje para un código que no existe, ya usado o caducado: así no se puede
    // averiguar cuáles son válidos probando.
    private function findUsableCode(string $code): PairingCode
    {
        $pairingCode = $this->activeCodes($code)->lockForUpdate()->first();

        if ($pairingCode === null) {
            throw ValidationException::withMessages([
                'pairing_code' => 'El código no es válido o ha caducado.',
            ]);
        }

        return $pairingCode;
    }

    private function staysUsable(PairingCode $pairingCode): bool
    {
        return $pairingCode->reusable && config('pairing.allow_reusable');
    }

    private function generateFreeCode(): string
    {
        for ($attempt = 0; $attempt < self::MAX_GENERATION_ATTEMPTS; $attempt++) {
            $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

            if (! $this->isActive($code)) {
                return $code;
            }
        }

        throw new RuntimeException('No se ha encontrado un código de emparejamiento libre.');
    }

    private function isActive(string $code): bool
    {
        return $this->activeCodes($code)->exists();
    }

    private function activeCodes(string $code): Builder
    {
        return PairingCode::query()
            ->where('code_hash', KeyedHash::of($code))
            ->whereNull('used_at')
            ->where('expires_at', '>', now());
    }
}
