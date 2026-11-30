# Privacidad y tratamiento de datos

Este documento técnico no es una política legal definitiva ni demuestra cumplimiento del RGPD. Convive trata información potencialmente sensible de menores; la demostración debe usar exclusivamente datos sintéticos.

| Información | Finalidad y ubicación |
|---|---|
| Identidad visible, grupo, tutoría, accesibilidad y personas de confianza | Autorización y presentación; PostgreSQL. |
| Emociones elegidas, peticiones, estado y zona | Comunicación y seguimiento; PostgreSQL y, en el simulador, almacenamiento local según sus funciones. |
| Incidencias, participantes, textos de testigos, asistencia, conducta y actividad académica | Contexto y revisión profesional; PostgreSQL. Los textos pueden contener datos de terceros. |
| Audio de dictado | Captura y transcripción en el navegador; el texto resultante puede enviarse al servidor. |
| Relato enmascarado, referencias, grupos, horarios y zonas | Si se activa la IA de demostración y se solicita, se envían al proveedor externo. |

La tabla de testigos no tiene columna para usuario remitente ni IP; eso no garantiza anonimato de extremo a extremo: un texto puede identificar a alguien y servidores, redes o registros externos podrían conservar metadatos. La revisión sí identifica al profesional. El seudónimo `ALUMNO_N` sustituye algunos nombres reconocidos, es contextual y reversible mediante correspondencias locales; anonimización exigiría impedir razonablemente la reidentificación, cosa que aquí no está demostrada.

**Qué sale del equipo.** Las solicitudes, relatos enviados y notas llegan a Laravel. El navegador puede descargar el modelo de dictado y recursos gráficos referenciados por URL; estas conexiones también generan metadatos de red. Solo si se solicita el análisis y se ha activado el modo demo sale el relato parcialmente enmascarado y su contexto hacia OpenRouter. No se debe usar ese flujo con información real de menores. El token y parte del perfil del alumno permanecen en el navegador emparejado; el acceso a ese perfil del navegador y la desvinculación deben gestionarse, especialmente si el equipo se comparte. Si falla la revocación remota, olvidar el token localmente no lo invalida en el servidor.

El formulario público de testigo no exige una cuenta ni tiene un limitador específico visible en su componente. La sesión web y los registros de infraestructura son ámbitos distintos de la tabla de relatos. Antes de uso real deben revisarse abuso, minimización y acceso a sesiones y metadatos. Las emociones elegidas, relatos y contexto pueden ser sensibles aunque el modelo no tenga un campo específico de diagnóstico.

El pulsador público de demostración no identifica al emisor en el registro de aviso. Laravel usa la IP efectiva para limitar el POST y la infraestructura puede conservar metadatos. El catálogo expone códigos y nombres de zonas sin sesión; mantén esta modalidad en un entorno con datos sintéticos.

Las políticas restringen fichas y testigos por perfil, pero las peticiones abiertas tienen un alcance docente más amplio para atenderlas. Antes de cualquier uso real hacen falta evaluación de impacto, base jurídica y responsabilidades, información a familias y alumnado, acuerdos con proveedores, plazos de conservación y borrado, control de acceso, revisión de registros, gestión de incidentes y validación independiente. No se ha comprobado una política completa de retención automática. Véanse [seguridad](seguridad.md) e [IA](inteligencia-artificial.md).

Fuentes: `backend/database/migrations/`, `backend/app/Policies/`, `backend/app/Services/Incidents/IncidentNarrativeResolver.php`, `simulator/js/queue.js`.
