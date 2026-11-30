<?php

return [

    'code_ttl_days' => 7,

    'max_attempts_per_minute' => 5,

    // Los códigos reutilizables solo existen para el enlace del jurado. Apagado por defecto: sin
    // esta variable, un código marcado como reutilizable se gasta al primer uso como cualquier otro.
    'allow_reusable' => (bool) env('PAIRING_ALLOW_REUSABLE', false),

];
