# Limitaciones del MVP

| Estado | Limitación |
|---|---|
| Comprobado en código | Pulsera y botón físico son simulados; no se acredita hardware operativo. |
| Comprobado en código | R5 nunca activa ausencia por falta de calendario y cobertura fiables. Las señales no son diagnósticos ni están validadas clínicamente. |
| Comprobado en código | La IA externa solo está habilitada en modo demo; el enmascarado no garantiza anonimato y el contexto incluye grupos. |
| Comprobado en código | El dictado exige APIs compatibles, permiso y descarga inicial; fragmentos de hasta 30 segundos. |
| Comprobado en código | El formulario de testigos no recoge usuario en su tabla, pero el texto puede identificar y la infraestructura puede conservar metadatos. |
| Dificultad comunicada | Persisten problemas de navegación o accesibilidad en Firefox tras correcciones técnicas. La reevaluación completa con NVDA sigue abierta: no se sabe qué observaciones concretas seguían fallando. Se recomienda Chrome o Chromium para la demo, sin garantía general. |
| Advertencias observadas | `MOUSE_INTERACTIVE_ONLY` en envoltorios de diálogos Flux de Perfil y Seguridad; efecto con NVDA sin determinar. El enlace de reenvío sin `href` se detectó en código y no apareció con las cuentas verificadas. |
| Pendiente de evaluación | Batería E2E completa tras los últimos cambios, 194 comprobaciones `incomplete` de E3, validación exhaustiva con tecnologías de asistencia, rendimiento, escalabilidad, disponibilidad y recuperación. |
| Riesgo potencial | Interrupciones de red, entrega retrasada, exposición de tokens locales, errores de transcripción o de interpretación. |
| Fuera del flujo operativo de esta copia | No se ha localizado un conector activo de Aules/Moodle ni un generador de resúmenes; las vistas consumen datos sembrados y la IA interpreta relatos concretos. |
| Modo de demostración | El pulsador público está habilitado por defecto y permite generar avisos sin identificar al emisor. El limitador no autentica. El modo se limita a una demo controlada con datos sintéticos. |
| Experimental | Moodle es independiente. La vista `/z/{code}` es un prototipo de ficha web de zona, separado de los códigos QR imprimibles. |
| NaviLens: recurso de demostración | Los [dos códigos generados](../recursos/navilens/README.md) usan enlaces intermediarios de la demo; para otro centro o servidor deben comprobarse o adaptarse sus destinos. No se acredita instalación física, alcance, distancia de lectura, reconocimiento ni validación con personas usuarias. |
| Antes de exponer la aplicación | Restringir el registro público, revisar el alcance docente de Avisos y la protección contra abuso del formulario público, y separar secretos de zona y códigos de demo de cualquier integración real. |
| Pendiente de validación en centros reales | No hay evidencia de implantación o impacto educativo en centros reales. Requiere revisión humana, evaluación con personas usuarias, protección jurídica y comprobaciones de privacidad, seguridad y operación. |

La cola local no convierte el sistema en un canal de emergencia garantizado. El despliegue de demostración requiere endurecimiento, copias y operación supervisada. Véanse [privacidad](privacidad.md), [seguridad](seguridad.md) y [pruebas](pruebas.md).

La batería E3 no acredita accesibilidad integral: usa un solo motor y estados concretos. El dictado local necesita HTTPS o localhost, permiso de micrófono y descarga inicial; enviar ayuda o guardar en Laravel sigue requiriendo conectividad. Véanse la [evaluación automatizada](evaluacion-de-accesibilidad.md), la [evaluación manual posterior](evaluaciones-manuales-posteriores-a-e3.md) y las [validaciones pendientes](validaciones-manuales.md).
