<?php

return [

    // La pulsera consulta el estado de su petición cada 3 s (20 al minuto) y además manda sus
    // pulsaciones. 120 deja margen de sobra sin dejar que una pulsera rota tumbe el servidor.
    'requests_per_minute' => 120,

];
