# Validaciones manuales pendientes

Las comprobaciones siguientes están **pendientes de acreditar en la versión entregada**. La [evaluación manual posterior a E3](evaluaciones-manuales-posteriores-a-e3.md) conserva las observaciones, las verificaciones técnicas y la persistencia comunicada en Firefox. Prioriza reproducir los escenarios con combinaciones de navegador y lector registradas, un historial de Avisos poblado y los selectores dinámicos de Incidencias, Zonas y Aules. Registra fecha, versiones, tema, resolución, pasos y resultado con datos sintéticos. Las referencias WCAG orientan la revisión.

| ID | Pantalla / objetivo | Procedimiento | Resultado esperado | Evidencia requerida | WCAG relacionado |
|---|---|---|---|---|---|
| NV-01 | Identidad: nombre y rol | Recorrer enlace con NVDA; comparar con texto visible | Nombre completo y destino comprensibles | Transcripción o grabación autorizada | 2.5.3, 4.1.2 |
| NV-02 | Alumnado: paginación y foco | Cambiar página con NVDA y teclado | Página anunciada y foco comprensible | Secuencia y anuncio | 2.4.3, 4.1.3 |
| NV-03 | Fichas: fechas y emociones | Leer valores y contexto con NVDA | Fechas y emociones completas y comprensibles | Transcripción | 1.3.1, 1.1.1 |
| NV-04 | Avisos: actualización y errores | Resolver en entorno sintético y provocar validación | Estado y errores asociados y anunciados | Secuencia y anuncios | 3.3.1, 4.1.3 |
| NV-05 | Resúmenes, tablas, leyendas y SVG | Navegar encabezados, celdas y alternativas | Relaciones y datos equivalentes comprensibles | Transcripción con estructura | 1.1.1, 1.3.1 |
| KB-01 | Navegación, pestañas, formularios y selectores | Recorrer con Tab, Mayús+Tab y teclas pertinentes | Orden lógico y operación sin ratón | Recorrido y foco | 2.1.1, 2.4.3 |
| KB-02 | Avisos y estados dinámicos | Mantener foco durante sondeo; abrir y cerrar controles | Sin trampas ni robo de foco; recuperación clara | Secuencia antes y después | 2.1.2, 2.4.3 |
| KB-03 | Todas: foco visible | Recorrer controles en ambos temas y zoom | Foco visible y no oculto | Capturas revisadas | 2.4.7, 2.4.11 |
| VO-01 | Identidad y controles | Activar por voz usando textos visibles | Comandos coherentes con nombres accesibles | Comandos y resultados | 2.5.3 |
| BV-01 | Acceso y formularios | Probar zoom 200 % y 400 %, texto ampliado y errores | Contenido y controles utilizables sin corte injustificado | Capturas y pasos | 1.4.4, 1.4.10 |
| BV-02 | Ajustes y controles | Revisar contraste real, hover, foco y seleccionado en ambos temas | Texto y estados distinguibles | Mediciones y capturas | 1.4.3, 1.4.11 |
| BV-03 | Visualizaciones y formularios | Activar colores forzados y revisar etiquetas | Información conservada sin depender del color | Capturas y lectura | 1.4.1, 1.4.11 |
| DA-01 | Mapa y plano | Revisar protanopía, deuteranopía, tritanopía y monocromatismo | N0–N4 distinguibles con texto y recuentos | Método, imágenes y observaciones | 1.4.1 |
| DA-02 | Leyendas y alternativas | Comparar rangos, tabla, plano y mapa | Datos y niveles equivalentes | Tabla comparativa | 1.3.1, 1.4.1 |
| PK-01 | Clave de acceso | Revisar contraste, solapamiento, salto de línea y altura en ambos temas y zoom | Texto legible y control visible | Capturas y medición | 1.4.3, 1.4.10 |
| PK-02 | Otros usos de clave de acceso | Recorrer cada uso con dispositivo compatible | Flujo funcional y comprensible | Pasos y resultado sin secretos | 2.1.1, 3.3.2 |

Las 194 ocurrencias `incomplete` no son infracciones confirmadas: evaluar las 192 de Zonas y las dos de acceso con los procedimientos visuales anteriores.

## Observaciones de las revisiones estáticas

- **Pulsera y botón de zona:** las revisiones detectaron confirmaciones anticipadas en el registro emocional y en la ayuda. En `simulator/js/main.js`, esta copia muestra espera antes de confirmar y distingue fallos y respuestas inciertas. Queda por comprobar con lector el orden de espera, resultado y error, también en el emparejamiento y el botón de zona, con respuesta lenta o desconexión.
- **Avisos:** el tablero conserva el sondeo cada tres segundos; silenciar el sonido no lo pausa. Queda por valorar si la actualización es esencial en este flujo y comprobar los anuncios de zona, desconexión y recuperación. Con dos sesiones sintéticas, conviene editar una nota mientras se mueve o resuelve el aviso: verificar borrador, selección y foco incluso con el historial cerrado.
- **Formularios y navegación:** comprobar si los errores simultáneos se anuncian sin interrumpirse, adónde va el foco al pasar de paso o al retirar el último control de una lista, y si el cursor virtual sigue los cambios de ruta. El simulador de zona de Laravel ya no añade una región principal dentro de la del layout; el árbol accesible sigue por comprobar.
- **Acceso y dictado:** distinguir añadir una clave de acceso de verificarla al iniciar sesión; comprobar errores, cancelación, retorno de foco y controles deshabilitados durante la espera. En el dictado, verificar que el aviso de límite y el resultado sean perceptibles aunque se actualice el progreso.
