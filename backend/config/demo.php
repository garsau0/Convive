<?php

return [

    // Fuera del entorno local, si no se configura, el seeder genera una contraseña.
    'user_password' => env('DEMO_USER_PASSWORD') ?: (env('APP_ENV', 'production') === 'local' ? 'ConviveDemo2026' : null),

    // Código de la tarjeta de Lucas, el mismo que usa el simulador (simulator/js/config.js)
    'pairing_code' => '482913',

    // Clave del seeder para probar la API autenticada de los botones de zona.
    'zone_key' => 'demo-zona-2026',

    'zone_alerts_enabled' => env('DEMO_ZONE_ALERTS_ENABLED', true),

];
