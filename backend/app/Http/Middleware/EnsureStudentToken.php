<?php

namespace App\Http\Middleware;

use App\Models\Device\UseCases\DeviceUseCases;
use App\Models\Student\Student;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// La API de la pulsera solo acepta tokens de alumno. Va después de auth:sanctum.
class EnsureStudentToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isStudentToken($request)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }

    private function isStudentToken(Request $request): bool
    {
        $user = $request->user();

        return $user instanceof Student
            && $user->tokenCan(DeviceUseCases::TOKEN_ABILITY);
    }
}
