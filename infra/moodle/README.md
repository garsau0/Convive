# Moodle local de experimentación

Esta carpeta prepara un Moodle 4.5 con PostgreSQL 17, usuarios, cursos y matrículas inventados. Es un recurso independiente que conserva el trabajo inicial de exploración de Aules. **La vista Aules de Convive funciona con los seeders del backend**; no existe aquí un conector que lea este Moodle aplicando variables en Laravel. No es un requisito para instalar Convive ni demostrar sus reglas.

La documentación de desarrollo registró una comprobación de la API de Moodle el 26-11-2026, en Windows con Docker Desktop y Moodle 4.5.16. No acredita una sincronización actual.

## Uso local opcional

En una instalación aislada, desde `infra/moodle/`, `docker compose up -d` prepara el sitio descrito en [`docker-compose.yml`](docker-compose.yml). La URL configurada es `http://host.docker.internal:8080`. En Docker Desktop suele estar disponible ese nombre; en otros entornos puede requerir resolución local explícita. Las contraseñas del Compose y del [blueprint](aules-demo.blueprint.json) son fixtures, no credenciales de despliegue. El Compose publica el puerto 8080: revisa su alcance de red antes de iniciarlo.

El script [`crear-token.php`](crear-token.php) puede habilitar el servicio web móvil y generar un token para el usuario de servicio de ese Moodle local:

```bash
docker compose exec moodle sh -c 'php /blueprints/crear-token.php'
```

Hazlo solo para explorar el Moodle local sintético. La salida contiene un token; no lo compartas. Repetir el comando crea tokens adicionales. Guarda la configuración y los volúmenes si quieres conservar el sitio; `docker compose stop` detiene los servicios sin eliminar el volumen.
