<?php

namespace App\Models\Common;

/**
 * HMAC con la clave de la app para secretos cortos que hay que poder buscar (códigos de la
 * pulsera, claves de los botones de zona). bcrypt no sirve porque no deja buscar por el hash, y
 * un hash sin clave de un código de 6 cifras se rompe probando el millón de combinaciones.
 */
class KeyedHash
{
    public static function of(string $secret): string
    {
        return hash_hmac('sha256', $secret, config('app.key'));
    }

    public static function matches(?string $hash, string $secret): bool
    {
        return $hash !== null && hash_equals($hash, self::of($secret));
    }
}
