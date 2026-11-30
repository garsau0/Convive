# Despliegue en Raspberry Pi

Desde una Raspberry Pi con Linux ARM64 y Docker con Compose v2, usa la [instalación desde los archivos distribuidos](../INSTALACION.md): conserva la estructura de carpetas, configura `.env`, instala las dependencias bloqueadas con Sail, migra y compila. Necesita red para descargar imágenes y dependencias. Para acceso desde otro equipo configura explícitamente el origen accesible y el proxy; para dictar desde otro equipo se necesita HTTPS. Si sirves el mando desde Laravel con `scripts/build-mando.sh`, un solo origen puede ofrecer web y simuladores. Si publicas el proxy Node por separado, incluye `/mando/` y `/mando/zone-alerts` sin cambiar sus rutas. No se ha ejecutado este procedimiento en una Raspberry durante la preparación.

[`deploy.sh`](../deploy.sh) corresponde al entorno anterior. Requiere Linux, Docker y complemento Compose, Git, `flock`, Python 3 y `sha256sum`; advierte si no está en ARM64. Recomienda 2 GB de intercambio para compilar y avisa si quedan menos de 4 GB libres; no son una garantía de capacidad. El modo normal y `--fresh` requieren una copia limpia en `develop` con `origin/develop` accesible y avance rápido posible. Un ZIP no satisface estas precondiciones; el repositorio público por sí solo tampoco las garantiza. Para `--seed`, el script usa el código presente y requiere `.env` y entorno configurados; su resumen final también consulta metadatos Git. Usa la guía de instalación para operar una copia sin Git.

## Preparación y operación

Desde la raíz de una copia autorizada, `./deploy.sh` exige `develop` y árbol limpio, actualiza mediante avance rápido y, en primera instalación interactiva, pregunta URL y credenciales, genera secretos si procede y crea `backend/.env` privado. Genera clave solo en primera instalación si falta; prepara Sail, imágenes y dependencias, inicia PostgreSQL y Laravel, espera a la base, migra y compila recursos. En primera instalación carga datos si la base está vacía; en actualizaciones normales no ejecuta seeders automáticamente. El simulador se inicia como servicio Node con proxy a Laravel. PostgreSQL usa volumen `sail-pgsql`; detener servicios no elimina ese volumen.

| Opción | Efecto |
|---|---|
| Sin opción | Actualiza código, instala o migra conservando datos. |
| `--fresh` | Actualiza primero; después ejecuta `migrate:fresh --seed --force` si se escribe `BORRAR` en una terminal interactiva. **Elimina todos los datos de la base**; cancelar el borrado no revierte la actualización de código. |
| `--seed` | No actualiza el código. Ejecuta la misma regeneración destructiva tras escribir `BORRAR`. |
| `--configure-ai` | Configuración interactiva de la clave y activación de OpenRouter. La aplicación también requiere `CONVIVE_DEMO_MODE=true` para interpretar relatos sintéticos. |
| `--configure-proxy` | Autoriza explícitamente la pasarela detectada tras comprobar publicación local y pedir confirmación. |
| `--start`, `--stop` | Inicia o detiene servicios sin borrar datos. |
| `--status`, `--logs`, `--help` | Estado, seguimiento de registros o ayuda. |

Ejemplos de consulta desde la raíz: `./deploy.sh --status` y `./deploy.sh --logs`. Revisa registros antes de compartirlos: pueden contener datos sensibles. Mantén copias probadas antes de actualizar; no uses las opciones destructivas para solucionar problemas sin autorización.

## HTTPS y red

Para URL HTTPS, la primera instalación del script configura publicación local de Laravel y cookies seguras; TLS debe terminar en un proxy externo. En la instalación manual, ajusta `APP_URL` y `ASSET_URL` al origen HTTPS, usa `SESSION_SECURE_COOKIE=true` y configura `TRUSTED_PROXIES` con las IP explícitas de los proxies que Laravel realmente recibe. Laravel solo confía en la cabecera reenviada de protocolo en esos proxies. El script no instala ni configura Tailscale o Funnel; su configuración, certificados y controles de acceso quedan fuera de Convive. Revisa también la exposición del simulador y Vite. Si Laravel y el simulador tienen orígenes distintos, el simulador debe conservar su propio acceso al proxy API bajo `/mando/` y `/api/v1` según cómo sirva la página.

Si falla PostgreSQL, revisa estado y registros, volumen y conexión efectiva; si falla compilación, revisa espacio y memoria; si falla micrófono, revisa HTTPS y permisos. No regeneres `APP_KEY` de una instalación existente. Este despliegue es de MVP, no una garantía de seguridad, recuperación o alta disponibilidad. Fuentes: `deploy.sh`, `backend/compose.yaml`.
