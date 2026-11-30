# API de dispositivos

La API original usa la base `/api/v1`. Fuentes: [rutas](../backend/routes/api.php), [controladores](../backend/app/Http/Controllers/), [validación](../backend/app/Http/Requests/) y [recursos](../backend/app/Http/Resources/). El [contrato OpenAPI](../docs/api/openapi.yaml) incluye también las rutas de demostración bajo `/mando`. Los ejemplos de credenciales son ficticios o referencias a variables privadas. Los recursos se envuelven normalmente en `data`; la validación JSON de Laravel devuelve `message` y `errors`.

| Método y ruta | Autenticación | Finalidad y resultado |
|---|---|---|
| `GET /health` | Ninguna | Estado: 200, `{"status":"ok"}`. No comprueba todas las dependencias. |
| `POST /devices/pair` | Ninguna; límite de intentos | `pairing_code` cadena de seis dígitos y `device_name` cadena hasta 100; 201 con token y alumno. Código inválido, usado o caducado: validación 422; límite: 429. |
| `DELETE /devices/current` | Token de alumno | Revoca token y desvincula dispositivo; 204 sin cuerpo. |
| `GET /me` | Token de alumno | 200 con alumno, grupo, perfil de accesibilidad y personas de confianza. |
| `GET /zones` | Token de alumno | 200 con colección de zonas. |
| `GET /zones/{code}` | Token de alumno | 200 zona; 404 si no existe. Código en minúsculas, dígitos y guiones. |
| `POST /check-ins` | Token de alumno | 201 con registro emocional creado. |
| `POST /help-requests` | Token de alumno | 201 nueva o 200 si ya hay una abierta, que puede actualizarse. |
| `GET /help-requests/active` | Token de alumno | 200 con petición abierta o `{"data":null}`. |
| `GET /help-requests/{id}` | Token de alumno | 200 petición propia; 404 si no existe o pertenece a otro alumno. |
| `POST /help-requests/{id}/cancel` | Token de alumno | 200 cancelada; 404 si no es propia; 409 si ya está cerrada. |
| `POST /zone-alerts` | Cabecera `X-Zone-Key`, no token de alumno; límite de peticiones | `zone_code` obligatorio; 201 nuevo o 200 agrupado, 401 clave incorrecta, 404 zona inexistente, 422 formato inválido. |

Las rutas de pulsera requieren un token Sanctum de alumno con habilidad `student` (401 si no se cumple y 429 al superar 120 peticiones por minuto por token). El emparejamiento limita a cinco peticiones por minuto por IP. La API de zona con clave limita a 30 por minuto por `zone_code`; no usa el token de alumno. Para recibir errores JSON en las rutas de demostración, usa `Accept: application/json`.

## Cuerpos y respuestas

- Emparejar: `pairing_code`, `device_name`. Respuesta `data.token` y `data.student` con `id`, `display_name`, `group`, `avatar_url`, `accessibility_profile`, `trusted_adults`. La credencial se entrega en claro al cliente; protégela.
- Emoción: `emotion` entre `good`, `okay`, `bad`, `sad`, `angry`, `scared`, `dont_know`; `moment` entre `arrival`, `after_break`, `other`; `zone_code` opcional y existente. Devuelve `id`, `emotion`, `moment`, `zone_code`, `created_at`.
- Ayuda: `level` entre `uncomfortable`, `scared`, `urgent`; `zone_code` opcional existente; `target_adult_id` opcional, entero y vinculado como persona de confianza; `source` opcional `app` o `button`, por defecto `app`. Devuelve `id`, `level`, `status`, `zone`, `target_adult`, `responder` y fechas de creación, visto, camino, resolución y cancelación.
- Aviso de zona: `zone_code` obligatorio con letras minúsculas, números o guiones; `X-Zone-Key` debe corresponder a la zona. Devuelve `id`, `zone`, `presses`, `created_at`, `last_pressed_at`.
- Una zona devuelve `code`, `name`, `type`, `pictogram_url`, `nearest_help`. Los recursos de fecha usan la zona horaria escolar configurada.

## Ejemplos

```bash
# Código de ejemplo no funcional: utiliza el autorizado en tu entorno.
curl -X POST http://localhost:8000/api/v1/devices/pair \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"pairing_code":"000000","device_name":"Simulador"}'
```

La respuesta 201 contiene `data.token` y `data.student`; su contenido depende del alumno. Para el resto, guarda el token en una variable de entorno privada, nunca en el historial compartido:

```bash
curl http://localhost:8000/api/v1/me -H "Authorization: Bearer $TOKEN_ALUMNO" -H 'Accept: application/json'
curl -X POST http://localhost:8000/api/v1/check-ins -H "Authorization: Bearer $TOKEN_ALUMNO" -H 'Content-Type: application/json' -H 'Accept: application/json' -d '{"emotion":"good","moment":"other"}'
curl -X POST http://localhost:8000/api/v1/help-requests -H "Authorization: Bearer $TOKEN_ALUMNO" -H 'Content-Type: application/json' -H 'Accept: application/json' -d '{"level":"urgent","source":"button"}'
curl http://localhost:8000/api/v1/help-requests/active -H "Authorization: Bearer $TOKEN_ALUMNO" -H 'Accept: application/json'
curl -X POST http://localhost:8000/api/v1/help-requests/1/cancel -H "Authorization: Bearer $TOKEN_ALUMNO" -H 'Accept: application/json'
curl -X DELETE http://localhost:8000/api/v1/devices/current -H "Authorization: Bearer $TOKEN_ALUMNO" -H 'Accept: application/json'
curl -X POST http://localhost:8000/api/v1/zone-alerts -H "X-Zone-Key: $CLAVE_ZONA" -H 'Content-Type: application/json' -H 'Accept: application/json' -d '{"zone_code":"zona-ejemplo"}'
```

El identificador y la zona son ilustrativos. Para consultar zonas bajo `/api/v1`, usa `GET /zones` y `GET /zones/{code}` con el token de alumno; para una petición concreta usa `GET /help-requests/{id}`. La clave debe corresponder a la zona configurada y se verifica por HMAC; el pulsador público de la siguiente sección utiliza otro contrato.

## API de demostración de zona

La integración de demostración se incorporó en `9e1a871`. Las rutas se registran en [`bootstrap/app.php`](../backend/bootstrap/app.php), fuera de los grupos de sesión web y de API versionada. `DEMO_ZONE_ALERTS_ENABLED` está habilitada por defecto; al desactivarla, ambos controladores responden 404 a peticiones válidas. El simulador integrado del panel usa Livewire y su propia política y límite; no depende de estas rutas.

| Ruta | Solicitud y respuesta |
|---|---|
| `GET /mando/zone-alerts` | Sin cuerpo, sesión ni cabecera especial. 200 con `{"data":[{"code":"patio-pista-trasera","name":"Patio: pista trasera"}]}` como ejemplo parcial; catálogo real ordenado por nombre, sin claves. Devuelve `Cache-Control: no-store`. 404 si la demo está desactivada. |
| `POST /mando/zone-alerts` | `Content-Type: application/json`, `X-Convive-Demo: zone-alert` y `{"zone_code":"patio-pista-trasera"}` con una zona existente. 201 si crea un aviso y 200 si suma una pulsación; devuelve `data.id`, `data.zone` (recurso completo), `data.presses`, `data.created_at` y `data.last_pressed_at`. |

El seeder crea `patio-pista`, `patio-pista-trasera`, `pasillo-1`, `banos-planta-baja`, `comedor`, `aula-1b`, `aula-2a` y `entrada`. En modo conectado, el catálogo sale de PostgreSQL y refleja las zonas de la instalación; en modo simulado lo suministra el cliente.

El POST valida que `zone_code` sea una cadena obligatoria con patrón `^[a-z0-9-]+$` (422 en validación JSON). Un código válido pero inexistente da 404. Tras validar el cuerpo, el controlador impide la operación si la demo está desactivada (404) o si el cuerpo no es JSON o la cabecera falta o difiere (403). El limitador puede contestar antes que la validación: con demo activa aplica diez peticiones por minuto por IP efectiva (429) y no hay un limitador específico para el GET. Detrás del proxy varios clientes pueden compartir el cupo si Laravel los ve con la misma IP. `X-Convive-Demo` distingue la petición y obliga a una comprobación CORS del navegador al cruzar orígenes; no autentica.

El caso de uso bloquea la zona en una transacción. Si el último aviso abierto de esa zona está pendiente o en camino, con última pulsación hace como máximo 120 segundos, incrementa `presses` y actualiza `last_pressed_at`; si no encuentra uno, crea un aviso pendiente de origen `button`. Tanto la API original como la demo usan esta agrupación. El pulsador web reduce dobles envíos en el cliente; no existe una clave de idempotencia para reintentos.

**Alcance:** cualquier persona o cliente que alcance el endpoint puede generar avisos sin identificarse. El limitador reduce determinados abusos, pero no sustituye a la autenticación; no es una configuración adecuada para una implantación pública en un centro educativo. El proxy Node reenvía estas rutas al mismo endpoint de Laravel; si Laravel no responde, puede devolver 502 y no cambia a modo falso. Sin proxy, la página muestra el modo simulado y opera sobre la API falsa de Node, que no implementa este endpoint de demostración. [Interfaces de zona, uso y fallos de conexión](simulador.md#pulsadores-de-zona).
