# Referencia de producto

Convive surge del [reto Educación](https://hackathonaccesibilidad.es/navilens/retoeducacion) del **I Hackathon de Tecnologías Accesibles e Inclusivas — Alicante 2026**. IG Formación y APSA propusieron el reto. El diseño evolucionó de una aplicación para tablet a la simulación web de una pulsera, con un objetivo más acotado: permitir que el alumnado comunique bienestar o pida apoyo con un gesto. La web profesional recoge esos avisos y permite documentar y revisar actuaciones.

La [referencia de diseño](design.md) conserva alternativas exploradas. El [alcance entregado](../documentacion/funcionalidades.md), la [demostración](../DEMOSTRACION.md) y las [reglas de atención](../documentacion/reglas-de-deteccion.md) se contrastaron con la implementación.

## Personas para entender el recorrido

Lucas, Ana y Marta son personajes sintéticos del entorno de prueba. Lucas representa a quien puede necesitar ayuda sin explicar un hecho en el momento. Ana representa a la docente que recibe el aviso y puede atenderlo. Marta representa a coordinación, que conoce relatos y señales distribuidas por el centro. El formulario de testigo permite aportar una observación incluso sin usar la pulsera. No se han medido resultados de convivencia con estas personas ficticias.

## Glosario

| En la documentación | En código y datos |
|---|---|
| Alumno, docente, coordinación | `student`, `user`, roles `teacher` y `coordinator` |
| Persona de confianza | `trusted_adult` |
| Registro emocional elegido; momento | `check_in`; `arrival`, `after_break`, `other` |
| Solicitud de ayuda y nivel | `help_request`; `uncomfortable`, `scared`, `urgent` |
| Estado de solicitud | `sent`, `seen`, `on_the_way`, `resolved`, `cancelled` |
| Aviso de zona; comunicación de testigo | `zone_alert`; `witness_report` |
| Incidencia y vínculo explícito de alumnado | `incident`, `incident_student` |
| Señal y nivel de atención | `risk_signal`, `attention_level`: `none`, `watch`, `priority` |
| Dispositivo, código y perfil | `device`, `pairing_code`, `accessibility_profile` |
| Instantánea académica y referencia externa | `lms_activity`, `external_id` |
