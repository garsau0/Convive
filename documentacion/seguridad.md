# Seguridad

Esta es una revisión documental, no una auditoría de seguridad ni una prueba de intrusión.

## Acceso y autorización

La configuración de Fortify habilita registro público; la migración de usuarios asigna rol docente por defecto. Las rutas docentes exigen sesión y correo verificado; una cuenta nueva verificada puede entrar al ámbito docente, y la política de Avisos permite ver solicitudes abiertas más allá de las tutorías. Es necesario restringir el alta antes de exponer la plataforma. La web ofrece contraseña, segundo factor, códigos de recuperación y claves de acceso según configuración y contexto seguro. `StudentPolicy` restringe fichas a tutoría, confianza o coordinación; `WitnessReportPolicy` reserva revisión a coordinación. Solo quien atiende o coordinación puede resolver el aviso en camino.

La API usa Sanctum con token de `Student` y habilidad `student`, no una cuenta docente. El código de seis cifras se guarda mediante HMAC con `APP_KEY`, dura siete días por configuración y normalmente es de un uso. El modo reutilizable es excepcional para demo. La revocación del token desvincula el dispositivo; en la configuración actual de Sanctum no hay caducidad global de tokens. Hay límites para emparejamiento y uso de pulsera; la clave de zona también se verifica por HMAC. Formularios y API validan entradas. Las rutas web usan el marco Laravel y su protección CSRF; no debe suponerse que ello protege API sin sesión o servicios externos.

## Infraestructura y precauciones

Compose publica servicios según variables de enlace; la [instalación](../INSTALACION.md) limita el acceso de la web, la base y el simulador. El despliegue HTTPS puede terminar TLS fuera de Laravel; autoriza únicamente proxies conocidos. `backend/.env.example` usa sesiones en base de datos, sin cifrado de su contenido por defecto y con duración configurable; comprueba configuración, cookies, copias y gestión de claves antes de una implantación. El correo de ejemplo va a logs y puede incluir enlaces de verificación o recuperación; no compartas registros. El código de emparejamiento y la clave del seeder son fixtures sintéticos. La clave interna del JavaScript del pulsador solo la acepta el servidor Node falso; no habilita la API de zona con clave en Laravel.

La [API pública de demostración](api.md#api-de-demostración-de-zona) viene habilitada. Cualquiera que alcance el endpoint puede generar avisos de zona sin identificarse. La cabecera de demostración no autentica y el límite por IP no sustituye el control de acceso. Las rutas no requieren sesión web ni comprueban el permiso del simulador integrado. Limita su uso a datos sintéticos y un entorno controlado; `DEMO_ZONE_ALERTS_ENABLED=false` desactiva esta API. Eso no convierte el resto del MVP en una implantación apta para exposición pública.

Antes de uso real: revisión independiente de permisos y amenazas, seguridad del formulario público, límites y registros de infraestructura, actualización de dependencias, cifrado y recuperación de copias, protección del servidor, seguimiento de vulnerabilidades y respuesta a incidentes. No se ha verificado la configuración efectiva desplegada. Fuentes: `backend/routes/`, `backend/app/Policies/`, `backend/app/Http/Middleware/EnsureStudentToken.php`, `backend/config/fortify.php`, `backend/compose.yaml`, `deploy.sh`.
