# Hoja de ruta propuesta

Estas líneas son propuestas, no compromisos acordados, fechas ni funcionalidades ya implementadas.

- **Corto plazo:** completar documentación de configuración, aclarar estado de Aules y verificar recorridos y fallos de conexión con datos sintéticos.
- **Consolidación técnica:** revisar concurrencia, migraciones, integridad, observabilidad y copias recuperables; mantener contratos y dependencias.
- **Validación con usuarios:** codiseñar con alumnado, familias y profesionales, sin sustituir protocolos del centro; evaluar comprensión y ausencia de daño.
- **Dispositivos físicos:** construir y evaluar un prototipo real de pulsera y botón de zona, autonomía, conectividad, seguridad y adaptación táctil antes de atribuirles capacidades.
- **Accesibilidad:** revisar las 194 comprobaciones incompletas, teclado, lectores reales, voz, zoom, contraste, visualizaciones y carga cognitiva con personas usuarias; seguir la [lista de validaciones pendientes](validaciones-manuales.md).
- **Privacidad y seguridad:** evaluar riesgos para menores, retención, acceso, amenazas, proveedores y respuesta a incidentes antes de datos reales.
- **Escalabilidad:** medir carga y disponibilidad; decidir arquitectura a partir de resultados, no de expectativas.
- **Centros educativos:** acordar responsabilidades y protocolos humanos, formación y soporte, con evaluación jurídica e institucional.
- **Impacto:** definir indicadores y metodología ética; distinguir adopción y experiencia de cualquier afirmación causal sobre convivencia.

## Viabilidad de una implantación

El recorrido local muestra qué piezas son suficientes para una demostración: un servidor web, una base PostgreSQL y navegadores, sin exigir conexión a Aules ni IA externa. Esa base técnica no fija presupuesto ni capacidad. Un centro tendría que decidir quién atiende cada canal, en qué horario y cómo deriva los casos conforme a su protocolo. Una prueba controlada debería empezar con simulaciones y medir recepción, seguimiento, comprensión y carga profesional, con una vía alternativa de atención.

Un piloto real añadiría integración de datos autorizada, soporte, mantenimiento del dispositivo y sustituciones, recursos para formación, responsabilidad sobre registros y evaluación de privacidad. La conveniencia de comprar o construir hardware, sus costes de operación y la futura integración con sistemas del centro se deben decidir después de validar esas necesidades. La carpeta no acredita acuerdos con centros ni una oferta económica.
