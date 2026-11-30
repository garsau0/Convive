# Evaluación automatizada de accesibilidad y de interfaz

## Resumen ejecutivo y alcance

Entre E0 y E3 se evaluó cuatro veces una misma matriz de **352 escenarios**, no 1.408 escenarios independientes. En E3, con el instrumento R1, se ejecutaron y superaron los 352, sin fallos ni omisiones. No se detectaron infracciones axe atribuibles al producto bajo las reglas y estados evaluados. Permanecen **194 ocurrencias de comprobaciones incompletas de contraste** y las [validaciones manuales](validaciones-manuales.md).

El resultado no es una certificación ni una medida porcentual de conformidad WCAG. El objetivo interno de contraste AAA es una aspiración de diseño, no una declaración de conformidad AA o AAA.

**Versión evaluada y versión entregada.** Las 352 pruebas superadas son el resultado histórico de E3, anterior a `78ed347`. No se ha vuelto a ejecutar la matriz completa. La tabla siguiente identifica intervenciones posteriores observables por lectura de código. La [evaluación manual complementaria](evaluaciones-manuales-posteriores-a-e3.md) distingue primera revisión, once observaciones de NVDA, investigación técnica y reevaluación; la comunicación final confirma dificultades persistentes en Firefox.

| Área | Intervención que se reconoce en esta copia |
|---|---|
| Aules | [`Overview.php`](../backend/app/Livewire/Aules/Overview.php) valida fechas, orden y grupo antes de las consultas o el parseo; la [vista](../backend/resources/views/livewire/aules/overview.blade.php) anuncia errores y condiciona la presentación de métricas. |
| Avisos | El [tablero](../backend/resources/views/livewire/help-requests/board.blade.php) presenta tarjetas con encabezados, controles contextualizados y avisos de validación y actualización; intenta recuperar el foco tras cambios. |
| Alumnado | El [listado](../backend/resources/views/livewire/students/index.blade.php) anuncia resultados y paginación, y recupera foco sobre el enlace previo o la búsqueda cuando se pierde. |
| Incidencias | El [formulario](../backend/resources/views/livewire/incidents/create.blade.php) etiqueta selectores de participación por persona, anuncia análisis y coincidencias y enfoca el selector del alumno recién añadido cuando lo encuentra. |
| Zonas | La [vista](../backend/resources/views/livewire/zones/overview.blade.php) da nombre a las regiones de plano y mapa y les añade acceso por Tab cuando detecta desbordamiento. |

Son cambios de implementación observables; el orden, la oportunidad y la duplicación de anuncios dependen también de la combinación de navegador y lector. Véanse las [observaciones estáticas y validaciones manuales pendientes](validaciones-manuales.md).

## Metodología, herramientas y entorno

Playwright ejecuta escenarios en Chromium; axe-core analiza estados concretos y adjunta `violations`, `incomplete`, `passes` e `inapplicable`. La aserción exige cero `violations`. Se emplean las etiquetas `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa` y `wcag22aa`; axe 4.14.1 no contiene reglas etiquetadas `wcag22a`. La matriz no abarca todos los criterios WCAG.

E3 utilizó Arch Linux, Node 26.13.1, npm 12.2.3, Playwright 1.65.1, axe-core 4.14.1 y Chromium headless shell 159.0.8154.6; un worker, cero reintentos, timeout 45 s y capturas responsive activadas. Backend y simulador eran locales; los recursos frontend estaban compilados. Se incluyeron perfiles docente, coordinación y público según escenario; claro y oscuro; 1920 × 1080, 1366 × 768, 390 × 844 y 320 × 800. No todas las pruebas recorren todas las combinaciones. Véanse [metodología](../recursos/evaluacion/metodologia.md) y [matriz real](matriz-de-pruebas.md).

La versión del Chromium de E0 no está acreditada. No se demuestra identidad de todos los datos o recursos históricos. Solo se compararon hashes históricos de siete archivos de producto; no había hash previo del CSS compilado para acreditar su identidad exacta entre E2 y E3.

## Evolución de las cuatro evaluaciones

| Indicador | E0 | E1 | E2 | E3 |
|---|---:|---:|---:|---:|
| Instrumento | R0 | R0 | R0 | R1 |
| Descubiertas / ejecutadas | 352 / 352 | 352 / 352 | 352 / 352 | 352 / 352 |
| Superadas | 249 | 249 | 344 | 352 |
| Fallidas | 103 | 103 | 8 | 0 |
| Omitidas | 0 | 0 | 0 | 0 |
| Porcentaje de pruebas superadas | 70,7 % | 70,7 % | 97,7 % | 100 % |
| Duración JSON, segundos | 512,6 | 503,6 | 386,1 | 380,9 |

Las duraciones son observaciones individuales, no un benchmark.

![Barras: pruebas superadas E0 249, E1 249, E2 344 y E3 352; E3 usa R1.](../recursos/evaluacion/graficos/superadas.svg)

![Barras: pruebas fallidas E0 103, E1 103, E2 8 y E3 0.](../recursos/evaluacion/graficos/fallidas.svg)

**E0 — línea base:** 249 pruebas superadas y 103 fallidas. Se clasificaron 95 fallos de producto relacionados con accesibilidad o reflow por investigar y ocho del instrumento. Una prueba puede contener varias infracciones.

**E1 — correcciones manuales:** ningún cambio de estado respecto a E0. Desaparecieron ocho ocurrencias ARIA de paginación, pero esas ocho pruebas siguieron fallando por el nombre accesible compartido de identidad. Una mejora real puede quedar oculta por otra infracción de la misma prueba. No hubo regresiones de estado.

**E2 — correcciones sistemáticas del producto:** se recuperaron 95 pruebas; los fallos bajaron de 103 a ocho, una reducción relativa del 92,2 % y un incremento de 27,0 puntos porcentuales. No hubo transición de superada a fallida. Las causas de producto originales no se reprodujeron bajo las condiciones evaluadas. Los ocho fallos restantes eran del instrumento.

**E3 — corrección independiente del instrumento:** R1 sustituyó el locator ambiguo de Aules. Las otras 344 pruebas mantuvieron su resultado superado y las ocho de Aules alcanzaron por primera vez sus mediciones responsive. No hubo modificación intencionada del producto entre E2 y E3. Esas ocho recuperaciones no son por sí solas una mejora adicional del producto.

## Categorías

| Categoría | Total | E0 | E1 | E2 | E3 |
|---|---:|---:|---:|---:|---:|
| Matriz axe | 224 | 132 | 132 | 224 | 224 |
| Responsive | 104 | 94 | 94 | 96 | 104 |
| Navegación | 7 | 7 | 7 | 7 | 7 |
| Teclado y temas | 7 | 7 | 7 | 7 | 7 |
| Foco | 4 | 4 | 4 | 4 | 4 |
| Infraestructura e iniciales | 6 | 5 | 5 | 6 | 6 |
| Total | 352 | 249 | 249 | 344 | 352 |

La categoría de infraestructura e iniciales incluye una prueba que también analiza accesibilidad del panel docente; no se suma otra vez a las 224 de la matriz axe.

![Barras de E3: matriz axe 224 de 224; responsive 104 de 104; navegación 7 de 7; teclado 7 de 7; foco 4 de 4; infraestructura 6 de 6.](../recursos/evaluacion/graficos/categorias.svg)

## Causas raíz

| Causa | E0 | E1 | E2 | E3 |
|---|---:|---:|---:|---:|
| A11Y-001: identidad | 89 | 89 | 0 | 0 |
| A11Y-002: paginación | 8 | 0 | 0 | 0 |
| A11Y-003: contraste de ajustes | 8 | 8 | 0 | 0 |
| A11Y-004: acceso a 320 px | 2 | 2 | 0 | 0 |
| TEST-001: selector de Aules | 8 | 8 | 8 | 0 |

Las asociaciones se solapan: no se suman como pruebas independientes. [Detalle de componentes, impacto y pendientes](../recursos/evaluacion/hallazgos-y-correcciones.md).

![Barras etiquetadas por causa y evaluación; los valores coinciden con la tabla anterior y las asociaciones se solapan.](../recursos/evaluacion/graficos/causas.svg)

## Infracciones y comprobaciones incompletas

Una **prueba** es un escenario ejecutado; una **regla** es una comprobación axe; una **infracción** es un resultado negativo; una **ocurrencia de nodo** es un nodo notificado en una ejecución. Un elemento puede repetirse en resoluciones o temas: las ocurrencias no son elementos únicos ni causas independientes.

| Ocurrencias `violations` del producto | E0 | E1 | E2 | E3 |
|---|---:|---:|---:|---:|
| `label-content-name-mismatch` | 89 | 89 | 0 | 0 |
| `aria-prohibited-attr` | 8 | 0 | 0 | 0 |
| `color-contrast` | 16 | 16 | 0 | 0 |
| **Total** | **113** | **105** | **0** | **0** |

Existe además un nodo `button-name` sintético en cada evaluación: se crea deliberadamente en la prueba de infraestructura para comprobar la detección y no es un defecto de Convive.

![Barras: 113, 105, 0 y 0 ocurrencias confirmadas del producto en E0, E1, E2 y E3, respectivamente.](../recursos/evaluacion/graficos/infracciones.svg)

| Ocurrencias `incomplete` | E0 | E1 | E2 | E3 |
|---|---:|---:|---:|---:|
| `color-contrast` | 132 | 192 | 194 | 194 |
| `aria-prohibited-attr` | 25 | 33 | 0 | 0 |
| **Total** | **157** | **225** | **194** | **194** |

![Barras de comprobaciones incompletas: contraste 132, 192, 194 y 194; ARIA 25, 33, 0 y 0 en E0 a E3.](../recursos/evaluacion/graficos/incomplete.svg)

En E3 hay 192 ocurrencias de contraste incompleto en el plano SVG de Zonas: 80 con fondo solapado, 48 con contenido demasiado corto y 64 con nodo de imagen. Las otras dos son del texto del botón de clave de acceso, cuyo fondo axe no pudo determinar por superposición parcial. Esto puede ser una limitación automática o requerir revisión visual; no demuestra contraste insuficiente. Las 16 leyendas de Zonas aparecen en `passes` de ARIA y no reaparecen las incompletas anteriores del resumen de Avisos; la lectura real sigue pendiente.

## Caso de estudio: acceso a 320 px

| Evaluación | Tema | Viewport | Documento | Diferencia |
|---|---|---:|---:|---:|
| E0 y E1 | Claro y oscuro | 320 px | 372 px | 52 px |
| E2 y E3 | Claro y oscuro | 320 px | 320 px | 0 px |

![Esquema de medidas, no una captura: antes el documento mide 372 px frente a viewport de 320; después ambos miden 320.](../recursos/evaluacion/graficos/reflow.svg)

Se adaptaron el texto y altura del botón de clave de acceso, los mínimos de cuadrícula y el panel; la recuperación quedó en flujo normal. No se ocultó el problema mediante `overflow-x: hidden`. La medición no demuestra por sí sola WCAG 1.4.10: quedan zoom al 400 %, texto ampliado, errores, controles y otros usos de `passkey-verify`.

## Caso de estudio: Aules y TEST-001

R0 usaba `getByLabel('Grupo')`, que coincidía parcialmente con la región «Filtros del periodo y grupo» y el combobox «Grupo». Las ocho pruebas se detenían antes de medir. R1 usa `getByRole('combobox', { name: 'Grupo', exact: true })`, sin cambiar aserciones, umbrales, temas, resoluciones, perfiles ni producto. La prueba comprueba visibilidad en el estado inicial y no cambia el grupo.

| Resolución | Tema | Viewport | Documento | Diferencia |
|---|---|---:|---:|---:|
| 1920 × 1080 | Claro / oscuro | 1920 | 1920 | 0 |
| 1366 × 768 | Claro / oscuro | 1366 | 1366 | 0 |
| 390 × 844 | Claro / oscuro | 390 | 390 | 0 |
| 320 × 800 | Claro / oscuro | 320 | 320 | 0 |

Cada fila resume dos pruebas: las ocho mediciones constan en [CSV](../recursos/evaluacion/responsive-aules.csv) y cumplieron la tolerancia original de ≤ 1 px. La lista de elementos fuera de pantalla es diagnóstica, no una aserción independiente; excluye ciertos contenedores y elementos con coordenada izquierda negativa.

## Limitaciones y conclusiones

Solo se evaluó Chromium y estados concretos. Foco DOM no valida cursor virtual de NVDA; axe no sustituye revisión manual. La ausencia de overflow global no garantiza texto sin cortar ni accesibilidad de contenedores desplazables. No se evaluaron exhaustivamente zoom, voz, daltonismo, passkeys, multifactor, micrófono, Whisper, OpenRouter o reglas de negocio. La batería no demuestra seguridad ni privacidad.

Las correcciones de producto recuperaron 95 pruebas; la corrección del instrumento permitió completar otras ocho. El resultado automatizado favorable convive con 194 comprobaciones incompletas y [validaciones manuales pendientes](validaciones-manuales.md). No hay certificación formal ni declaración de conformidad global.
