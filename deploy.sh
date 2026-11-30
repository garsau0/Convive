#!/usr/bin/env bash
set -Eeuo pipefail

ROOT=$(cd -- "$(dirname -- "$(readlink -f -- "${BASH_SOURCE[0]}")")" && pwd -P)
BACKEND="$ROOT/backend"
MODE=${1:---deploy}
trap 'printf "Error en la línea %s. Despliegue detenido; no se han eliminado volúmenes.\n" "$LINENO" >&2' ERR
fail() { printf 'Error: %s\n' "$*" >&2; exit 1; }
warn() { printf 'Aviso: %s\n' "$*" >&2; }
help() {
    cat <<'HELP'
Uso: deploy.sh [--fresh|--seed|--configure-ai|--configure-proxy|--start|--stop|--status|--logs|--help]
  Sin opción: actualizar develop e instalar o migrar conservando datos.
  --fresh: actualizar y borrar la base de datos para cargar la demo.
  --seed: borrar la base de datos y cargar la demo con el código actual.
  --configure-ai: configurar o desactivar OpenRouter.
  --configure-proxy: autorizar explícitamente el gateway local de Docker.
  --start / --stop: arrancar / detener sin modificar datos.
  --status / --logs: consultar servicios / seguir registros.
HELP
}
[[ $# -le 1 ]] || fail 'Solo se admite una opción.'
case "$MODE" in --help) help; exit 0;; --deploy|--fresh|--seed|--configure-ai|--configure-proxy|--start|--stop|--status|--logs) ;; *) help; exit 1;; esac
[[ $(uname -s) == Linux ]] || fail 'Se necesita Linux.'
for cmd in docker git flock python3 sha256sum; do command -v "$cmd" >/dev/null || fail "Falta $cmd; instálalo manualmente."; done
docker compose version >/dev/null || fail 'Instala el complemento Docker Compose.'
docker info >/dev/null 2>&1 || fail 'Docker no está disponible o el usuario no tiene permisos; revisa el servicio y el grupo docker.'
exec 9>"${TMPDIR:-/tmp}/convive-deploy-$(id -u).lock"
flock -n 9 || fail 'Ya hay un despliegue en curso.'
cd "$BACKEND"
export WWWUSER=$(id -u) WWWGROUP=$(id -g) COMPOSE_PARALLEL_LIMIT=1
compose() { docker compose --project-directory "$BACKEND" --env-file "$BACKEND/.env" -p convive-raspberry "$@"; }
app_exec() { compose exec -T -u "$(id -u):$(id -g)" laravel.test "$@"; }
artisan() { app_exec php artisan "$@" --no-interaction; }
seed_artisan() { artisan "$@" | sed '/Contraseña nueva:/c\Cuenta docente de demo creada; contraseña omitida.'; }
configure_proxy() {
    [[ -t 0 ]] || fail 'La autorización del proxy requiere una terminal interactiva.'
    if grep -Eq '^[[:space:]]*(export[[:space:]]+)?TRUSTED_PROXIES[[:space:]]*=' .env; then
        printf 'TRUSTED_PROXIES ya está definido; se conserva la configuración existente.\n'
        artisan config:clear
        printf 'Caché de configuración eliminada. Revisa el proxy autorizado si es necesario.\n'
        return
    fi
    local container gateway answer
    container=$(compose ps -q laravel.test)
    [[ -n $container ]] || fail 'Laravel debe estar arrancado para detectar su gateway.'
    gateway=$(docker inspect "$container" | python3 -c '
import ipaddress, json, sys
c = json.load(sys.stdin)[0]
ports = c["NetworkSettings"]["Ports"].get("80/tcp") or []
if not ports or any(p["HostIp"] != "127.0.0.1" for p in ports):
    sys.exit("Laravel debe estar publicado exclusivamente en 127.0.0.1.")
network = c["NetworkSettings"]["Networks"].get("convive-raspberry_sail")
if not network:
    sys.exit("No se ha encontrado la red Sail prevista.")
gateway = network.get("Gateway", "")
try:
    ipaddress.IPv4Address(gateway)
except ValueError:
    sys.exit("No se ha podido verificar el gateway IPv4.")
print(gateway)
') || fail 'No se ha podido verificar la publicación local y el gateway de Laravel.'
    printf 'Gateway detectado: %s. Esto no demuestra que sea un proxy autorizado.\n' "$gateway"
    printf 'Al confiar en él, cualquier proceso local que alcance Laravel podrá enviar X-Forwarded-Proto.\n'
    read -r -p '¿Confías en el proxy local que termina HTTPS? Escribe CONFIAR: ' answer
    [[ $answer == CONFIAR ]] || fail 'Proxy no autorizado; no se ha modificado .env.'
    CFG_GATEWAY="$gateway" python3 - <<'PY'
import os, re
from pathlib import Path
path = Path('.env')
text = path.read_text()
if re.search(r'^\s*(?:export\s+)?TRUSTED_PROXIES\s*=', text, re.M):
    raise SystemExit('TRUSTED_PROXIES ya existe; no se modificará.')
with path.open('a') as f:
    f.write(('' if not text or text.endswith('\n') else '\n') +
            'TRUSTED_PROXIES=' + os.environ['CFG_GATEWAY'] + '\n')
PY
    artisan config:clear
    printf 'Proxy autorizado. Si cambia el gateway, revisa TRUSTED_PROXIES manualmente.\n'
}
[[ $(uname -m) == aarch64 ]] || warn "Arquitectura $(uname -m); el destino previsto es ARM64."
if [[ $MODE == --deploy || $MODE == --fresh ]]; then
    cd "$ROOT"
    [[ $(git branch --show-current) == develop ]] || fail 'Sitúate manualmente en la rama develop.'
    [[ -z $(git status --porcelain --untracked-files=all) ]] || fail 'Hay cambios locales o archivos sin seguimiento; consérvalos y resuélvelos antes de actualizar.'
    old_script=$(sha256sum "$ROOT/deploy.sh" | cut -d' ' -f1)
    git fetch origin develop
    git merge --ff-only origin/develop || fail 'No es posible actualizar exclusivamente mediante fast-forward.'
    if [[ $old_script != "$(sha256sum "$ROOT/deploy.sh" | cut -d' ' -f1)" ]]; then
        printf 'El script ha cambiado; se reinicia con la nueva versión.\n'
        flock -u 9
        exec 9>&-
        exec "$ROOT/deploy.sh" "$MODE"
    fi
    cd "$BACKEND"
fi
first_install=false
if [[ ! -f .env ]]; then
    [[ $MODE == --deploy ]] || fail 'Falta backend/.env; ejecuta primero ./deploy.sh.'
    [[ -t 0 ]] || fail 'La primera instalación requiere una terminal interactiva.'
    printf 'Primera instalación: configura la URL accesible desde los clientes.\n'
    read -r -p 'APP_URL (por ejemplo http://hackathon:80): ' app_url
    [[ $app_url =~ ^https?://[^[:space:]\"\#]+$ ]] || fail 'APP_URL no es válida.'
    read -r -s -p 'Contraseña del profesorado (vacía para generar): ' demo_password; printf '\n'
    read -r -p 'Base PostgreSQL [laravel]: ' db_name
    read -r -p 'Usuario PostgreSQL [sail]: ' db_user
    read -r -s -p 'Contraseña PostgreSQL (vacía para generar): ' db_password; printf '\n'
    export CFG_APP_URL="$app_url" CFG_DEMO_PASSWORD="$demo_password" CFG_DB_NAME="${db_name:-laravel}" CFG_DB_USER="${db_user:-sail}" CFG_DB_PASSWORD="$db_password"
    umask 077
    python3 - <<'PY'
import os, re, secrets
from pathlib import Path
values = {'APP_NAME':'Convive', 'APP_ENV':'local', 'APP_DEBUG':'false', 'APP_LOCALE':'es',
          'APP_FALLBACK_LOCALE':'es', 'APP_URL':os.environ['CFG_APP_URL'],
          'DB_CONNECTION':'pgsql', 'DB_HOST':'pgsql', 'DB_PORT':'5432',
          'DB_DATABASE':os.environ['CFG_DB_NAME'], 'DB_USERNAME':os.environ['CFG_DB_USER'],
          'DB_PASSWORD':os.environ['CFG_DB_PASSWORD'] or secrets.token_hex(24),
          'DEMO_USER_PASSWORD':os.environ['CFG_DEMO_PASSWORD'] or secrets.token_hex(24),
          'OPENROUTER_ENABLED':'false',
          'PAIRING_ALLOW_REUSABLE':'true', 'CONVIVE_DEMO_MODE':'true'}
# Caracteres sencillos evitan diferencias entre la interpolación de Compose y Dotenv.
for key, value in values.items():
    if not re.fullmatch(r'[A-Za-z0-9_./:@+?=&%-]*', value):
        raise SystemExit('Caracteres no admitidos en ' + key + '; usa letras, números y _ . / : @ + ? = & % -')
text = Path('.env.example').read_text()
for key, value in values.items():
    text, count = re.subn(r'^'+key+r'=.*$', lambda m: key+'='+value, text, flags=re.M)
    if count != 1: raise SystemExit('Falta o se repite '+key+' en .env.example')
if os.environ['CFG_APP_URL'].startswith('https://'):
    for key, value in {'ASSET_URL': os.environ['CFG_APP_URL'],
                       'SESSION_SECURE_COOKIE': 'true',
                       'APP_BIND_ADDRESS': '127.0.0.1'}.items():
        if re.search(r'^'+key+r'=', text, flags=re.M):
            raise SystemExit('Revisa la variable existente en .env.example: '+key)
        text += '\n'+key+'='+value
    text += '\n'
text += '\nCOMPOSE_PROJECT_NAME=convive-raspberry\n'
with open('.env', 'x') as f: f.write(text)
PY
    unset CFG_APP_URL CFG_DEMO_PASSWORD CFG_DB_NAME CFG_DB_USER CFG_DB_PASSWORD demo_password db_password
    first_install=true
    printf 'Las contraseñas generadas, si las hay, están guardadas en backend/.env.\n'
fi
case "$MODE" in
    --stop) compose stop; exit;;
    --status) compose ps -a; exit;;
    --logs) compose logs -f; exit;;
    --start)
        [[ -x vendor/bin/sail && -f public/build/manifest.json ]] || fail 'Instalación incompleta; ejecuta ./deploy.sh.'
        compose up -d --no-build
        compose ps
        exit;;
    --configure-proxy)
        configure_proxy
        exit;;
    --configure-ai)
        [[ -t 0 ]] || fail 'La configuración de IA requiere una terminal interactiva.'
        app_exec true || fail 'Laravel debe estar arrancado para actualizar su configuración.'
        printf 'OpenRouter: [1] introducir o sustituir clave [2] conservar configuración [3] desactivar IA\n'
        read -r -p 'Opción: ' ai_choice
        case "$ai_choice" in
            1)
                read -r -s -p 'Nueva clave OpenRouter: ' ai_key; printf '\n'
                [[ $ai_key =~ ^sk-or-v1-[0-9a-fA-F]{64}$ ]] || fail 'Formato incompatible: se espera sk-or-v1- seguido de 64 caracteres hexadecimales.'
                export CFG_AI_KEY="$ai_key" CFG_AI_ACTION=enable
                unset ai_key
                ;;
            2) printf 'Configuración de IA conservada.\n'; exit 0;;
            3) export CFG_AI_ACTION=disable;;
            *) fail 'Opción no válida.';;
        esac
        python3 - <<'PY'
import os, re, tempfile
from pathlib import Path

path = Path('.env')
text = path.read_text()
values = {'OPENROUTER_ENABLED': 'true' if os.environ['CFG_AI_ACTION'] == 'enable' else 'false'}
if os.environ['CFG_AI_ACTION'] == 'enable':
    values['OPENROUTER_API_KEY'] = os.environ['CFG_AI_KEY']
for key, value in values.items():
    pattern = r'^' + key + r'=.*$'
    count = len(re.findall(pattern, text, flags=re.M))
    if count > 1:
        raise SystemExit('Variable duplicada en .env: ' + key)
    if count:
        text = re.sub(pattern, lambda m: key + '=' + value, text, flags=re.M)
    else:
        text += ('' if not text or text.endswith('\n') else '\n') + key + '=' + value + '\n'
fd, name = tempfile.mkstemp(prefix='.env.', dir='.')
try:
    os.fchmod(fd, path.stat().st_mode & 0o777)
    with os.fdopen(fd, 'w') as f:
        f.write(text)
    os.replace(name, path)
finally:
    if os.path.exists(name):
        os.unlink(name)
PY
        unset CFG_AI_KEY CFG_AI_ACTION
        artisan config:clear
        printf 'Configuración de OpenRouter actualizada. El formato no confirma que la clave sea válida.\n'
        exit;;
esac
printf 'Espacio disponible (KiB): %s\n' "$(df -Pk . | awk 'NR==2 {print $4}')"
awk '/MemTotal|SwapTotal/ {print}' /proc/meminfo
swap=$(awk '/SwapTotal/ {print $2}' /proc/meminfo)
(( swap >= 1900000 )) || warn 'Se recomiendan 2 GB de swap para compilar.'
space=$(df -Pk . | awk 'NR==2 {print $4}')
(( space >= 4000000 )) || warn 'Quedan menos de 4 GB libres; la instalación puede fallar.'
mkdir -p storage/framework
state=storage/framework
composer_hash=$(sha256sum composer.json composer.lock | sha256sum | cut -d' ' -f1)
if [[ ! -x vendor/bin/sail || ! -f $state/deploy-composer.hash || $(cat "$state/deploy-composer.hash") != "$composer_hash" ]]; then
    printf 'Preparando Sail con Composer en Docker…\n'
    docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "$BACKEND:/app" -w /app composer:2 install --no-interaction --prefer-dist --no-scripts --ignore-platform-reqs
fi
build_hash=$( { sha256sum compose.yaml composer.lock; find vendor/laravel/sail/runtimes/8.5 -type f -print0 | sort -z | xargs -0 sha256sum; } | sha256sum | cut -d' ' -f1)
if [[ ! -f $state/deploy-image.hash || $(cat "$state/deploy-image.hash") != "$build_hash" ]] || ! docker image inspect sail-8.5/app >/dev/null 2>&1; then
    compose build laravel.test
    printf '%s' "$build_hash" > "$state/deploy-image.hash"
fi
compose up -d --no-build pgsql laravel.test
if [[ ! -f $state/deploy-composer.hash || $(cat "$state/deploy-composer.hash") != "$composer_hash" || ! -f vendor/autoload.php ]]; then
    app_exec composer install --no-interaction --prefer-dist
    printf '%s' "$composer_hash" > "$state/deploy-composer.hash"
fi
artisan config:clear
# Leer la configuración efectiva desde Laravel, sin interpretar .env con el shell.
php_config='require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();'
app_key=$(app_exec php -r "$php_config"' echo config("app.key") ? "set" : "empty";')
if [[ $app_key == empty ]]; then
    [[ $first_install == true ]] || fail 'APP_KEY está vacía en backend/.env; recupera la clave original antes de continuar.'
    artisan key:generate --force
fi
if [[ $first_install == true && $app_url == https://* ]]; then
    printf 'HTTPS requiere autorizar el proxy local si este termina TLS antes de Laravel.\n'
    read -r -p '¿Configurar ahora el proxy local? [s/N]: ' configure_now
    if [[ $configure_now == s || $configure_now == S ]]; then
        configure_proxy
    else
        warn 'Configura el proxy cuando corresponda con ./deploy.sh --configure-proxy.'
    fi
fi
app_exec php -r "$php_config"'
if (!filter_var(config("app.url"), FILTER_VALIDATE_URL) || !in_array(parse_url(config("app.url"), PHP_URL_SCHEME), ["http", "https"], true)) {
    fwrite(STDERR, "APP_URL no es válida; corrígela en backend/.env.\n"); exit(1);
}
$c = config("database.connections.pgsql");
if (empty($c["database"]) || empty($c["username"]) || empty($c["password"])) {
    fwrite(STDERR, "Faltan DB_DATABASE, DB_USERNAME o DB_PASSWORD; corrige backend/.env.\n"); exit(1);
}'
app_exec php -r "$php_config"'
if (str_starts_with((string) config("app.url"), "https://") && !config("trustedproxy.proxies")) {
    fwrite(STDERR, "Aviso: HTTPS sin proxy autorizado. Si TLS termina en el host, usa ./deploy.sh --configure-proxy.\n");
}'
printf 'Esperando PostgreSQL…\n'
ready=false
for ((i=0; i<60; i++)); do
    if compose exec -T pgsql sh -c 'pg_isready -q -U "$POSTGRES_USER" -d "$POSTGRES_DB"'; then ready=true; break; fi
    sleep 2
done
[[ $ready == true ]] || fail 'PostgreSQL no responde después de 120 segundos.'
# Exigir la conexión local real, sin DB_URL ni socket ni configuración alternativa.
db_info=$(app_exec php -r "$php_config"'
$c=config("database.connections.pgsql");
if (config("database.default") !== "pgsql" || !empty($c["url"]) || ($c["host"] ?? null) !== "pgsql" || (string)($c["port"] ?? "") !== "5432" || !empty($c["unix_socket"])) {fwrite(STDERR,"Conexión PostgreSQL local no verificable.\n"); exit(1);}
$db=app("db")->connection(); $actual=$db->selectOne("select current_database() as name, inet_server_port() as port");
if ($actual->name !== $c["database"] || (int)$actual->port !== 5432) exit(1);
echo $actual->name, "@pgsql";') || fail 'Laravel no apunta a la base de datos local prevista.'
printf 'Base de datos efectiva: %s\n' "$db_info"
if [[ $MODE == --fresh || $MODE == --seed ]]; then
    [[ -t 0 ]] || fail 'La operación destructiva requiere una terminal interactiva.'
    printf 'ATENCIÓN: se eliminarán TODOS los datos de %s.\n' "$db_info"
    read -r -p 'Escribe BORRAR para continuar: ' answer
    [[ $answer == BORRAR ]] || fail 'Operación cancelada; no se han borrado datos.'
    seed_artisan migrate:fresh --seed --force
else
    if [[ $first_install == true ]]; then
        empty=$(app_exec php -r "$php_config"'
$n=app("db")->connection()->selectOne("select count(*) as n from pg_class c join pg_namespace n on n.oid=c.relnamespace where n.nspname not in (\x27pg_catalog\x27,\x27information_schema\x27) and n.nspname not like \x27pg_toast%\x27 and c.relkind in (\x27r\x27,\x27p\x27,\x27v\x27,\x27m\x27,\x27S\x27,\x27f\x27)"); echo $n->n;')
    fi
    artisan migrate --force
    if [[ $first_install == true && $empty == 0 ]]; then
        seed_artisan db:seed --force
    else
        printf 'No se ejecutan seeders automáticamente en una actualización.\n'
    fi
fi
npm_hash=$(sha256sum package.json package-lock.json | sha256sum | cut -d' ' -f1)
if [[ ! -f $state/deploy-npm.hash || $(cat "$state/deploy-npm.hash") != "$npm_hash" || ! -d node_modules ]]; then
    app_exec npm ci --no-audit --no-fund
    printf '%s' "$npm_hash" > "$state/deploy-npm.hash"
fi
# Compilar siempre para recoger cambios en fuentes, configuración y variables Vite.
app_exec npm run build
rm -f public/hot
artisan optimize:clear
compose up -d --no-build
printf '\nDespliegue: %s · %s\n' "$(git -C "$ROOT" branch --show-current)" "$(git -C "$ROOT" rev-parse --short HEAD)"
compose ps
app_exec php -r "$php_config"'
echo "Laravel: ", config("app.url"), "\n";
if (config("services.openrouter.enabled") && config("services.openrouter.api_key")) {
    echo "OpenRouter: activado y clave configurada\n";
} else {
    echo "OpenRouter: no disponible o desactivado; configura con ./deploy.sh --configure-ai\n";
}'
sim_port=$(compose port simulator 5174)
printf 'Simulador: publicación Docker %s; la dirección HTTPS depende del proxy configurado externamente.\n' "$sim_port"
if command -v tailscale >/dev/null; then tailscale ip -4 2>/dev/null || true; fi
warn 'HTTP remoto puede impedir el micrófono; no mezcles HTTPS con HTTP.'
printf 'Actualizar: ./deploy.sh | Arrancar: ./deploy.sh --start | Detener: ./deploy.sh --stop | Logs: ./deploy.sh --logs\n'
