<?php

$proxies = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))));

foreach ($proxies as $proxy) {
    if (! filter_var($proxy, FILTER_VALIDATE_IP)) {
        throw new InvalidArgumentException('TRUSTED_PROXIES solo admite direcciones IP explícitas separadas por comas.');
    }
}

return [
    'proxies' => array_values($proxies),
];
