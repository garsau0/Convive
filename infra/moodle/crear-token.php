<?php
// Solo para el Moodle local de la demo (datos inventados).
// 1. Activa el servicio web móvil igual que "Administración del sitio → General → App móvil".
// 2. Crea un token permanente para el usuario de servicio "integracion" y lo imprime.
//
// Uso: docker compose exec moodle php /blueprints/crear-token.php

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/webservice/lib.php');

$setting = new admin_setting_enablemobileservice('enablemobilewebservice', '', '', 0);
$setting->write_setting(1);

$service = $DB->get_record('external_services', ['shortname' => MOODLE_OFFICIAL_MOBILE_SERVICE], '*', MUST_EXIST);
$user = $DB->get_record('user', ['username' => 'integracion', 'deleted' => 0], '*', MUST_EXIST);

$token = \core_external\util::generate_token(
    EXTERNAL_TOKEN_PERMANENT,
    $service,
    (int) $user->id,
    context_system::instance(),
    0,
    '',
    'Conector de Aules (demo)'
);

echo $token . PHP_EOL;
