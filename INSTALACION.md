# Instalar Convive desde los archivos distribuidos

Este procedimiento prepara una **demostración local con datos sintéticos**. Se ha revisado contra los manifiestos, la configuración de Compose y los seeders; no se ha ejecutado una instalación limpia de esta copia.

## 1. Preparar el entorno

Si recibiste un ZIP, extráelo en una carpeta con permiso de escritura. Abre una terminal en la carpeta que contiene `README.md`, `backend/` y `simulator/`. Conserva esas dos carpetas como hermanas: Compose monta el simulador por ruta relativa. La instalación local no requiere `.git` ni acceso al repositorio privado. Conserva los archivos ocultos incluidos, en particular `backend/.env.example` y `backend/.npmrc`.

La opción de referencia usa **Docker Engine y Compose v2 en Linux**, o Docker Desktop con contenedores Linux en macOS o Windows (para estos comandos, una terminal Bash; en Windows, WSL 2 con integración de Docker). macOS y Windows son entornos previstos, sin comprobación en esta entrega. Necesitarás acceso de red para imágenes y dependencias y puertos locales disponibles. Docker ejecuta PHP 8.5 mediante Sail, PostgreSQL 18 y Node para el simulador: no hace falta instalar PHP, Composer ni PostgreSQL en el anfitrión.

Desde la carpeta raíz:

```bash
cd backend
cp .env.example .env
```

Edita `backend/.env` con un editor. Conserva `APP_ENV=local`, `DB_CONNECTION=pgsql`, `DB_HOST=pgsql` y `DB_PORT=5432`. Usa estos valores para limitar la web y el simulador a tu equipo:

```dotenv
APP_NAME=Convive
APP_URL=http://localhost:8000
APP_DEBUG=false
APP_BIND_ADDRESS=127.0.0.1
APP_PORT=8000
SIMULATOR_BIND_ADDRESS=127.0.0.1
SIMULATOR_PORT=5174
DB_BIND_ADDRESS=127.0.0.1
COMPOSE_PROJECT_NAME=convive_demo
```

Si ya existe un proyecto con ese nombre, elige otro identificador de Compose para crear un volumen independiente. Introduce contraseñas nuevas exclusivamente locales en `DB_PASSWORD` y `DEMO_USER_PASSWORD`; no reutilices credenciales. Deja `APP_KEY` vacía en esta primera instalación y `PAIRING_ALLOW_REUSABLE=false`. Mantén `CONVIVE_DEMO_MODE=false` y `OPENROUTER_ENABLED=false` para el recorrido habitual. `DEMO_ZONE_ALERTS_ENABLED=true` habilita el pulsador independiente y su API pública sin identificar al emisor; limítalo a la demostración local. Usa `DEMO_ZONE_ALERTS_ENABLED=false` para desactivar esa API (el simulador autenticado del panel sigue disponible); si había configuración cacheada, aplica `./vendor/bin/sail artisan config:clear`. Compose también declara el puerto de desarrollo `VITE_PORT` (5173 por defecto); aquí se usan recursos compilados y no se inicia ese servidor.

## 2. Instalar Sail antes de usarlo

`vendor/` no está incluido. Desde `backend/`, usa la imagen `composer:2` (Docker la descarga si no está disponible localmente) para instalar las dependencias bloqueadas y obtener el Dockerfile de Sail. Usa un entorno sin `COMPOSER_NO_DEV`: Sail es una dependencia de desarrollo.

```bash
docker run --rm -u "$(id -u):$(id -g)" \
  -e COMPOSER_HOME=/tmp/composer -v "$PWD:/app" -w /app \
  composer:2 install --no-interaction --prefer-dist --no-scripts --ignore-platform-reqs
```

La omisión de requisitos solo se aplica a este paso de preparación: la plataforma de Composer puede diferir de la runtime definitiva. Continúa en Sail, con validación normal de requisitos. Si lo prefieres y ya tienes PHP 8.5 con extensiones y Composer, puedes obtener `vendor/` mediante `composer install` en el anfitrión.

```bash
./vendor/bin/sail up -d --build
./vendor/bin/sail composer install --no-interaction --prefer-dist
./vendor/bin/sail composer check-platform-reqs
./vendor/bin/sail artisan key:generate
./vendor/bin/sail ps
```

Genera la clave solo para la base nueva. Cambiar `APP_KEY` de una instalación existente puede invalidar datos protegidos y códigos. Espera a que PostgreSQL aparezca saludable antes de migrar. En una base de demo **nueva y vacía**:

```bash
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed
./vendor/bin/sail node --version
./vendor/bin/sail npm --version
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

Vite Plus requiere Node `^22.18.0`, `^24.11.0` o `>=26.0.0`, según el lock; conviene Node 24 LTS actualizado. Si el runtime de Sail deja una versión incompatible, ejecuta los dos comandos `npm` en `backend/` desde el anfitrión con Node compatible. El Node 20 mínimo del simulador no sirve como referencia para compilar la web. El frontend tiene dependencias nativas: no reutilices `node_modules/` de otra plataforma. Los seeders escriben fixtures y pueden imprimir la contraseña de cuentas recién creadas; mantén esa salida en privado.

## 3. Abrir y comprobar

| Recurso | Dirección local con la configuración propuesta |
|---|---|
| Web de profesionales | `http://localhost:8000` |
| Simulador enlazado a Laravel | `http://localhost:5174/mando/` |
| Pulsador independiente, mediante el proxy | `http://localhost:5174/mando/zona.html` |
| Simulador de zona dentro del panel | `http://localhost:8000/panel/avisos-zona/simulador` (docente o coordinación con sesión y correo verificado) |
| Formulario de testigo | `http://localhost:8000/testigo` |
| Respuesta del backend | `http://localhost:8000/api/v1/health` |

Laravel debe devolver `{"status":"ok"}` en la última URL; esto comprueba la ruta, no la base ni el flujo completo. La misma ruta bajo el puerto del simulador atraviesa el proxy de Compose. Inicia sesión como `ana.llorens@example.test` (docente) o `marta.gisbert@example.test` (coordinación), con la contraseña sintética que elegiste antes de sembrar la base. Ambas cuentas salen de [`DemoSeeder.php`](backend/database/seeders/DemoSeeder.php); crear una cuenta por registro público no sustituye este paso. Repite solo en una base nueva: volver a sembrar no cambia contraseñas de cuentas ya creadas.

En el simulador elige **Usar el código de prueba** para asociar el navegador con Lucas, personaje sintético. En Laravel el código dura siete días y, con el ajuste anterior, se consume al usarlo. Conserva el mismo perfil del navegador para el recorrido. Continúa en la [demostración guiada](DEMOSTRACION.md).

## Alternativas y mantenimiento

**Sin contenedores.** En Linux o macOS, o en un entorno equivalente, prepara PHP 8.5 CLI con [Composer 2](https://getcomposer.org/download/) y extensiones de los locks (incluida `pdo_pgsql`), Node compatible, npm y una instancia PostgreSQL 18 con una base y usuario de demo dedicados. El manifiesto raíz admite `^8.3`, pero las dependencias de desarrollo bloqueadas elevan el mínimo. Desde `backend/`, copia `.env.example` a `.env`; usa `DB_HOST=127.0.0.1`, tus datos locales, `APP_URL=http://localhost:8000` y las opciones sintéticas anteriores. Ejecuta:

```bash
composer install
composer check-platform-reqs
php artisan key:generate
php artisan migrate
php artisan db:seed
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

En otra terminal, desde la raíz extraída:

```bash
cd simulator
PORT=5174 API_PROXY_TARGET=http://127.0.0.1:8000 npm run dev
```

**Solo simulador.** Desde `simulator/`, `npm run dev` con Node 20 o superior no necesita `npm ci`. Sin `API_PROXY_TARGET` sirve en `http://127.0.0.1:5173` con API falsa. No envía avisos al tablero.

**Servir el mando desde Laravel.** En Linux, desde la raíz de la entrega, `bash scripts/build-mando.sh` sustituye el directorio generado `backend/public/mando/`. Así, Laravel puede servir `http://localhost:8000/mando/` y `http://localhost:8000/mando/zona.html` directamente, si el servidor sirve los archivos de `public/`; el proxy Node no es necesario para esas URLs. El directorio generado no se distribuye; en macOS usa el proxy Node o un entorno con herramientas GNU.

**Desarrollo y actualizaciones.** `npm run dev` en `backend/` sirve recursos de desarrollo; no reemplaza al servidor Laravel. Para una instalación existente, conserva `.env`, `APP_KEY`, el nombre de proyecto Compose y el volumen, haz copia y revisa migraciones antes de ejecutarlas. Repite la instalación de dependencias bloqueadas, ejecuta `migrate` y recompila. Omite `key:generate` y `db:seed`; `migrate:fresh` borra las tablas y `docker compose down -v` elimina los volúmenes del proyecto. El [script `deploy.sh`](documentacion/despliegue.md) sirve al entorno histórico: su actualización exige `develop`, `origin/develop` y árbol limpio. No se usa para instalar desde un ZIP o una copia pública que no cumpla esas condiciones.

**Raspberry Pi y opciones.** Sigue este mismo procedimiento con Linux ARM64 y Docker Compose si partes de los archivos distribuidos; consulta [despliegue y HTTPS](documentacion/despliegue.md) para las precondiciones del script legado y los ajustes de red. OpenRouter es opcional y permanece desactivado en el flujo básico; consulta [variables y tratamiento de datos](documentacion/inteligencia-artificial.md#interpretación-externa). Para dictar usa un origen seguro (HTTPS o localhost), un micrófono autorizado y conexión para la descarga inicial del modelo. La escritura manual está disponible sin micrófono.

## Si algo falla

| Síntoma | Qué comprobar |
|---|---|
| No existe `vendor/bin/sail` | Ejecuta el paso de preparación desde `backend/`, con permisos de escritura y acceso a las dependencias. |
| Puerto ocupado | Ajusta `APP_PORT` y `APP_URL` juntos, `SIMULATOR_PORT`, `FORWARD_DB_PORT` o `VITE_PORT`; usa las URLs nuevas en navegador y pruebas. |
| Laravel no accede a PostgreSQL | Verifica que Compose está saludable y que el host es `pgsql` dentro de Sail. Cambiar `.env` no cambia credenciales de un volumen ya inicializado. |
| Falta el manifiesto de Vite | Revisa la versión de Node, el resultado de `npm ci` y `npm run build` y si existe un `public/hot` residual de desarrollo. |
| El mando avanza solo o no aparece en Avisos | Comprueba el puerto, el proxy y el modo de prueba. La API falsa cambia estados sin intervención. Si ya hay una solicitud abierta, Laravel la reutiliza. |
| El pulsador de zona no carga opciones | En modo conectado revisa `GET /mando/zone-alerts`, los seeders, `DEMO_ZONE_ALERTS_ENABLED` y el proxy. Si Laravel no responde, vuelve a abrir el simulador sin proxy solo para trabajar con su API falsa. |
| Código ya usado o caducado | Reutiliza el navegador emparejado. Para repetir desde cero, prepara otra instalación sintética con volumen y puertos propios. Esta copia no ofrece una pantalla docente para emitir códigos. |
| Dictado no disponible | Usa localhost o HTTPS, concede permiso y comprueba acceso al modelo y sus recursos en la primera descarga. Abrir la IP de otro equipo por HTTP normalmente no ofrece un contexto seguro. Siempre puedes escribir. |

El Moodle de [`infra/moodle/`](infra/moodle/README.md) es un entorno experimental independiente. No es necesario para las vistas con datos sintéticos de esta guía.
