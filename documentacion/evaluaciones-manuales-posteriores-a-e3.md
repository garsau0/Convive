# Evaluaciones manuales complementarias posteriores a E3

[Accesibilidad](accesibilidad.md) · [Evaluación automatizada E0–E3](evaluacion-de-accesibilidad.md) · [Validaciones pendientes](validaciones-manuales.md)

El proceso fue iterativo: evaluación automatizada → evaluación manual → identificación de barreras → investigación técnica → corrección localizada → verificación → reevaluación. Los resultados E0–E3 describen escenarios históricos de Playwright y axe-core. La evaluación manual con NVDA permitió detectar experiencias que la batería no mide por completo. La investigación de DOM, foco y árbol de accesibilidad aporta evidencia técnica distinta de la lectura y navegación efectivas con NVDA.

## Primera revisión posterior a E3

La revisión manual motivó cambios presentes en la versión entregada (referencia histórica `44dc968`). La lectura de implementación permite identificar estas intervenciones:

- **Avisos:** semántica de tarjetas, controles contextualizados, gestión de foco y anuncios dinámicos, y asociación de los errores de notas obligatorias con sus controles.
- **Alumnado:** navegación por los resultados, anuncios de coincidencias y paginación, y recuperación del enlace previo o del campo de búsqueda cuando desaparece el destino.
- **Incidencias:** etiquetas de campos, anuncios de coincidencias y análisis mediante IA, y foco en Participación del alumno recién añadido.
- **Zonas:** regiones del plano y del mapa con nombre y acceso por teclado cuando hay desbordamiento.
- **Aules:** validación de formato, orden de fechas y grupo antes de consultar o interpretar el periodo, para prevenir errores HTTP 500 debidos a periodos inválidos; comunicación de errores y presentación condicionada de métricas.

Estas intervenciones describen el código y la motivación de la revisión. No se dispone de evidencia de una validación completa con NVDA tras ese ciclo.

## Última revisión: detección e investigación

La evaluación manual con NVDA recogió once observaciones en cinco pantallas. La descripción del evaluador equivalente a «deshabilitar la detección del teclado» refleja una experiencia de navegación; no demuestra que la aplicación haya desactivado eventos JavaScript de teclado.

La investigación técnica usó Firefox 161.0, el inspector y el árbol de accesibilidad, inspección de listeners y DOM autenticado con JavaScript activo, cuentas y datos sintéticos, Livewire 4.4.10, Flux 2.22.0 y Alpine.js. Incluyó reproducciones mínimas aisladas, observación del foco DOM y actualizaciones reales de Livewire. Hubo una inspección preliminar en Chromium 158 con HTML renderizado y datos sintéticos que no reproducía plenamente el entorno autenticado con JavaScript activo. No consta la versión de NVDA ni la versión exacta de Chrome de la comprobación manual comunicada.

## Avisos: interactividad heredada y recuperación de foco

En [`board.blade.php`](../backend/resources/views/livewire/help-requests/board.blade.php), Firefox identificó un contenedor genérico pulsable sin semántica interactiva ni capacidad de recibir foco. Mostró `MOUSE_INTERACTIVE_ONLY`: «Los elementos sobre los que se puede hacer clic tienen que poder recibir el foco y deberían tener una semántica interactiva».

El párrafo «Solicitudes de ayuda individual y pulsadores de zona.» se encontraba en `p → div.page-heading-copy → header.page-heading → div.dashboard-page.notice-board[wire:id] → main#main-content`. No tenía listener propio. El contenedor raíz tenía una directiva `x-on:click` declarada por Convive: Alpine instalaba el listener mediante el JavaScript distribuido por Livewire. En la reproducción mínima con Firefox, un contenedor con listener exponía `Click`, su párrafo descendiente exponía `Click ancestor` y un contenedor equivalente sin listener no mostraba ese comportamiento. La causa demostrada estaba en el código de Convive; no se demostró un defecto de Livewire, Alpine ni Flux para este hallazgo.

La limpieza del mensaje de recuperación se trasladó a seis controles: botón de atención, campo de nota y botón de resolución, tanto para avisos individuales como de zona. Se conservaron sondeo, borradores, mensajes de recuperación, recepción, atención y resolución. En Firefox autenticado se verificó que salió el listener del contenedor, desapareció la advertencia y el párrafo conservó su semántica y dejó de exponer acciones de clic.

El observador de mutaciones también podía devolver el foco a un control anterior aunque la actualización no lo hubiera afectado. El código se restringió a cambios relevantes del DOM, incluida la desconexión y reinserción, y conserva la recuperación legítima cuando un control desaparece o deja de estar disponible. Estas comprobaciones no demuestran la conservación del cursor virtual de NVDA.

## Incidencias: confirmación explícita y destino del foco

En [`create.blade.php`](../backend/resources/views/livewire/incidents/create.blade.php), cambiar de opción en el selector de coincidencias podía confirmar de inmediato y actualizar el DOM, retirar el selector y trasladar el foco durante la exploración. Ahora la elección se confirma con **Confirmar alumno**. En Firefox autenticado se comprobó que las flechas recorrían las opciones, que el mero cambio no iniciaba la petición de selección y que la confirmación era explícita.

La búsqueda del destino de foco partía de un control que podía desaparecer tras la actualización. Se trasladó al formulario. En Firefox se comprobó que, al confirmar o añadir un alumno, el foco llegaba a **Participación** y que, al retirarlo, regresaba al buscador. Se conservaron los mecanismos de búsqueda, registro, IA y dictado.

Las cuatro mejoras de este ciclo corresponden a `78ed347` y a las dos vistas anteriores: retirada de interactividad heredada, restricción de recuperación de foco, confirmación explícita y corrección del destino de foco. El diff histórico revisado registró 35 inserciones y 9 eliminaciones. Este ciclo no cambió simuladores, API, dependencias, infraestructura ni reglas de negocio; su verificación no demuestra ausencia de regresiones.

## Revisión transversal con Firefox autenticado

| Pantalla | Verificación técnica con JavaScript activo |
|---|---|
| Avisos | No reapareció la advertencia en la raíz. La introducción mantuvo semántica de párrafo; el historial siguió abierto y su `summary` conservó el foco durante dos sondeos. El historial estaba vacío: no se comprobó la lectura de tarjetas históricas. |
| Alumnado | No se hallaron listeners equivalentes en el contenido estático inspeccionado. Los cinco selectores visibles tras abrir filtros avanzados expusieron nombres de opciones. |
| Incidencias | No se halló el mismo patrón de interactividad delegada. Se verificó la corrección del foco. Tipo, Zona y Participación expusieron nombres de opciones; Tipo mantuvo foco y valor durante una actualización de búsqueda. |
| Zonas | No se hallaron listeners equivalentes. Tipo de registro expuso tres opciones; dos cambios consecutivos mediante flechas conservaron el nodo y el foco tras las actualizaciones. |
| Aules | No se hallaron listeners equivalentes. Grupo expuso «Todos los grupos», «1º B» y «2º A»; dos cambios consecutivos mediante flechas conservaron el selector y el foco. |
| Otras pantallas | Ficha de alumno, Testigos, pulsadores web, NaviLens, inicio de sesión y Apariencia: no se observaron advertencias equivalentes en los estados inspeccionados. |

En **Perfil y Seguridad** se identificaron advertencias `MOUSE_INTERACTIVE_ONLY` asociadas a envoltorios de diálogos de Flux: `div.contents[data-flux-modal-trigger]`, `ui-close[data-flux-modal-close]` y diálogos con acciones `Click` ligadas a la interacción exterior. También se identificó en código un enlace de reenvío de verificación renderizado sin `href`; esa rama no apareció con las cuentas verificadas. No se demostró el efecto en NVDA. Se decidió no intervenir en la gestión de cuenta y autenticación sin una causa funcional demostrada, por el riesgo de regresiones en la entrega.

## Trazabilidad de las once observaciones

La columna de estado se refiere a la observación original, no solo al cambio de código. Las coincidencias entre un síntoma y un hallazgo técnico no acreditan causalidad completa.

| ID · pantalla | Síntoma comunicado | Investigación y causa demostrada | Corrección y verificación técnica | Estado pendiente |
|---|---|---|---|---|
| AV3-01 · Avisos | Interrupción de navegación al recorrer tarjetas | Se demostró la exposición de `Click ancestor` en el contenido descendiente de la raíz. También se localizó el riesgo de recuperación de foco sin un cambio relevante; no se aisló su efecto en NVDA al recorrer todas las tarjetas. | Listener trasladado a controles; desaparecieron la advertencia y las acciones de clic del párrafo. Observador de foco restringido. | Corrección técnica verificada para la interactividad heredada; pendiente de validación con NVDA. |
| AV3-02 · Avisos | Dificultad para recorrer el historial desplegado | Se inspeccionó historial abierto durante dos sondeos, sin tarjetas; sin causa demostrable para su recorrido. | Ajuste general de foco en Avisos; `summary` mantuvo el foco y el historial quedó abierto. | Parcialmente abordada; pendiente de reproducción con historial poblado y NVDA. |
| AL3-01 · Alumnado | Interrupción de navegación en el párrafo introductorio | No se halló listener equivalente en introducción en el estado inspeccionado; sin causa demostrable. | Sin corrección específica; inspección de contenido estático. | Pendiente de reproducción con NVDA. |
| AL3-02 · Alumnado | Interrupción de navegación en los títulos de la lista | No se halló listener equivalente en los estados estáticos inspeccionados; sin causa demostrable. | Sin corrección específica; se inspeccionaron contenidos y filtros, sin inferir lectura de títulos. | Pendiente de reproducción con NVDA. |
| IN3-01 · Incidencias | Dificultad para alternar entre campos e información | Se demostró un cambio de contexto al confirmar con el selector y un destino de foco buscado desde un nodo que podía desaparecer. | Confirmación explícita y búsqueda desde el formulario; verificados destino Participación y regreso a búsqueda. | Corrección implementada pendiente de validación con NVDA para el recorrido completo. |
| IN3-02 · Incidencias | Anuncio de posiciones de opciones sin su texto | Tipo, Zona y Participación expusieron nombres; se inspeccionó la selección de coincidencias con flechas. Sin causa demostrable del anuncio comunicado. | Confirmación explícita evita un cambio prematuro de contexto; Tipo mantuvo foco y valor. No se comprobó el anuncio. | Parcialmente abordada; pendiente de reproducir el anuncio con NVDA. |
| ZO3-01 · Zonas | Interrupción de navegación en la descripción de pulsadores | Inspección de contenido estático, sin listener equivalente ni causa demostrable. | Sin corrección específica. | Pendiente de reproducción con NVDA. |
| ZO3-02 · Zonas | Interrupción de navegación en el párrafo introductorio | Inspección de contenido estático, sin listener equivalente ni causa demostrable. | Sin corrección específica. | Pendiente de reproducción con NVDA. |
| ZO3-03 · Zonas | Problema percibido de navegación por párrafos | No se hallaron listeners equivalentes; el árbol y el foco DOM no reproducen el recorrido por párrafos con el cursor virtual. | Sin corrección específica. | Sin causa demostrable; pendiente de reproducción con NVDA. |
| ZO3-04 · Zonas | Anuncio incorrecto de opciones del selector | Tipo de registro mostró tres nombres; se inspeccionaron dos actualizaciones por flechas. Sin causa demostrable del anuncio. | Sin corrección específica; nodo y foco se conservaron en las dos actualizaciones. | Pendiente de comprobar el anuncio con NVDA. |
| AU3-01 · Aules | Interrupción de navegación por contenido estático | No se halló listener equivalente; Grupo expuso sus opciones, una comprobación distinta del recorrido por contenido estático. | Sin corrección específica del síntoma; selector y foco se conservaron tras dos actualizaciones. | Sin causa demostrable; pendiente de reproducción con NVDA. |

## Reevaluación y estado comunicado

La última comprobación comunicó que **persisten problemas de accesibilidad o navegación en Firefox** y que el funcionamiento observado en Chrome fue satisfactorio. No hubo tiempo para investigar todas las incidencias antes de la entrega. La persistencia se comunicó sin detalle suficiente para asignarla a observaciones concretas. No se considera superada la validación posterior completa con NVDA ni se ha demostrado la resolución de las once observaciones.

Queda pendiente establecer la relación exacta entre los síntomas, el navegador y NVDA; no se ha demostrado una causa transversal. Que el árbol exponga nombres no garantiza que se anuncien correctamente. Conservar el foco DOM no equivale a conservar la posición del cursor virtual. Se recomienda Chrome o Chromium para la demostración actual, a partir de lo comunicado en Chrome; esto no certifica ese entorno ni resuelve las barreras pendientes. Se requiere repetir recorridos con combinaciones concretas de navegador y lector, registrando versiones, pasos, contexto y resultados sin datos personales.

**Conclusión.** Convive incorporó accesibilidad desde el diseño. La combinación de pruebas automatizadas, evaluación manual e inspección técnica permitió identificar y corregir problemas concretos, con evidencias de alcance distinto. El resultado sigue siendo un MVP: no se ha repetido la batería automatizada completa desde los últimos cambios, persisten barreras comunicadas y no se establece conformidad global WCAG 2.2 ni certificación.
