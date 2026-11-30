# Accesibilidad

Convive aspira a una comunicación comprensible y a interfaces utilizables con teclado y lectores de pantalla. El diseño plantea objetivos superiores a los mínimos AA, pero **no se declara conformidad WCAG 2.2 ni certificación**. La [evaluación histórica E0–E3](evaluacion-de-accesibilidad.md) documenta las pruebas automatizadas y su alcance.

## Acceso físico y comunicativo

El [mando simulado](simulador.md) muestra cuatro opciones estables. La solicitud inicial no exige hablar ni escribir; los pictogramas complementan el texto. Una persona que necesita más apoyos puede requerir una vía distinta. La prueba web solo representa relieves y luz. El botón fijo de zona y el formulario de testigo son canales con otra finalidad; no sustituyen la atención personal.

Los [códigos QR accesibles NaviLens](../recursos/navilens/README.md) trasladan el acceso a la plataforma al entorno físico. Se propone colocarlos en puntos reconocibles del centro educativo, como aulas, pasillos, entradas, patios y zonas comunes. Con NaviLens GO o un lector QR compatible, una persona puede abrir desde su móvil el formulario de comunicación anónima de testigos o el simulador de la pulsera. Reducir los pasos de navegación y la necesidad de recordar direcciones es el objetivo de accesibilidad cognitiva de este acceso. Los códigos deben acompañarse de texto claro que explique su finalidad y de una alternativa al escaneo. Los materiales están generados para la demo; queda pendiente evaluar su colocación y uso con personas usuarias.

El dictado opcional tiene alternativa escrita, mensajes de preparación, grabación, transcripción y error. El componente intenta conservar el foco y la selección al añadir texto. La exactitud del reconocimiento y la gestión de espera requieren revisión manual.

## Acceso digital para alumnado y profesionales

El simulador usa botones nativos, pictogramas decorativos con etiquetas textuales, regiones anunciables y ajustes de tamaño y tema. La web usa regiones semánticas, nombres para controles, etiquetas asociadas, validación visible, recuperación de foco y pistas a lectores de pantalla. La paginación de Alumnado anuncia página y resultados; después de filtrar puede recuperar el enlace anterior o el campo de búsqueda. En Avisos hay sondeo periódico y actualización manual; las tarjetas usan encabezados y las notas se asocian a mensajes de error. Los estilos contemplan foco visible, reflow y temas claro y oscuro. El uso real de las claves de acceso depende del navegador y del dispositivo.

La web puede modificar el foco del documento y ofrecer semántica y avisos. NVDA y otras tecnologías de asistencia mantienen sus propios modos de exploración y foco y su cursor virtual; el comportamiento del DOM no acredita qué se anuncia ni cambia directamente esos modos.

## Datos que se pueden consultar sin interpretar colores

El mapa de calor y el plano usan cinco niveles N0–N4, con gris, verde, amarillo, naranja y rojo en variantes clara y oscura. Incluyen recuentos de avisos de zona e incidencias, identificadores, leyendas con rangos, tabla semántica y alternativas; los estilos prevén colores forzados. Expresan frecuencia relativa, no gravedad ni urgencia automática. Sus referencias son independientes: máximo por celda para el mapa y máximo del total por zona para el plano. Para recuento cero o máximo cero se usa N0; para el resto, `max(1, ceil(recuento / máximo × 4))`. La leyenda calcula límites enteros mediante `floor(máximo × nivel / 4)` y omite rangos vacíos. Estas medidas no sustituyen las [revisiones pendientes](validaciones-manuales.md) con personas usuarias, daltonismo y tecnologías de asistencia.

Los siguientes contrastes de texto sobre fondo se han calculado estáticamente a partir de los tokens CSS; no acreditan el contraste efectivo de cada representación SVG ni los bordes frente a sus superficies:

| Nivel | Claro: fondo / texto | Contraste | Oscuro: fondo / texto | Contraste |
|---|---|---:|---|---:|
| N0 | `#d4d6d8` / `#111111` | 12,96:1 | `#a3aab2` / `#101820` | 7,63:1 |
| N1 | `#88c99a` / `#102016` | 8,76:1 | `#5cbf80` / `#081a0e` | 7,92:1 |
| N2 | `#f2db59` / `#211a00` | 12,42:1 | `#d5bf45` / `#1c1700` | 9,70:1 |
| N3 | `#e99342` / `#251300` | 7,44:1 | `#ed994f` / `#211000` | 8,14:1 |
| N4 | `#a51d2d` / `#ffffff` | 7,46:1 | `#a31e30` / `#ffffff` | 7,54:1 |

## Evaluación y límites

Se conservan los [resultados E0–E3](evaluacion-de-accesibilidad.md). Las [evaluaciones manuales posteriores](evaluaciones-manuales-posteriores-a-e3.md) reúnen once observaciones de NVDA, las correcciones y la verificación técnica en Firefox. La última comprobación comunicó dificultades persistentes en Firefox y un funcionamiento satisfactorio en Chrome; no acredita que la revisión con NVDA esté superada. Las pruebas automatizadas de Chromium comprueban casos concretos de axe, navegación, foco, teclado y reflow, y no se han repetido íntegramente en `78ed347`. Quedan [validaciones pendientes](validaciones-manuales.md) de contraste del SVG y de la clave de acceso, zoom, colores forzados, anuncios durante el sondeo y recorridos completos con lectores y otras tecnologías.

## Matriz de evidencias

| Criterio WCAG 2.2 | Medida identificada | Alcance y evidencia | Estado | Limitación |
|---|---|---|---|---|
| 1.1.1 contenido no textual | Texto junto a pictogramas decorativos | `simulator/index.html` | Lectura estática | Revisar todos los recursos y nombres accesibles. |
| 1.3.1 información y relaciones | Controles HTML y etiquetas | Blade y simulador | Lectura estática parcial | Verificar tablas, pestañas y estructura en cada pantalla. |
| 1.4.1 uso del color | Texto y formas acompañan estados | Simulador y vistas | Lectura estática parcial | Revisar todas las gráficas y sus alternativas textuales. |
| 1.4.3 / 1.4.6 contraste | Tokens y script de contraste | `scripts/check_contrast.py`, CSS | Sin ejecución actual | El resultado de un script no cubre estados ni toda la interfaz. |
| 1.4.4 / 1.4.10 tamaño y reajuste | Tamaño configurable y diseño adaptable | CSS y controles de simulador | Revisión estática | Pendiente comprobar zoom y desplazamiento en ventanas reales. |
| 2.1.1 teclado | Botones y controles nativos | HTML y Blade | Revisión estática | Probar flujos completos, diálogos y componentes dinámicos. |
| 2.2.1 tiempo ajustable | Límite de 30 segundos y posibilidad de continuar | Componente de dictado | Parcial | Evaluar si avisos y límite son suficientes para cada persona. |
| 2.4.3 / 2.4.7 / 2.4.11 foco | Estilos de foco; conservación de selección al dictar | CSS y componente de dictado | Revisión estática | Comprobar foco visible, no oculto y orden tras actualizaciones. |
| 2.5.8 tamaño del objetivo | Clases de altura mínima en controles | Dictado y estilos | Parcial | Medir anchura, separación y todos los controles. |
| 3.3.1 / 3.3.2 errores y etiquetas | Validación y mensajes | Formularios Livewire | Revisión estática parcial | Comprobar asociación y anuncio de errores. |
| 4.1.2 / 4.1.3 nombre, función y estado | `role=status`, `aria-atomic` y nombres de botones | Dictado y simulador | Revisión estática | Probar anuncios repetidos, interrupciones y lector real. |

## Revisión propuesta con teclado y NVDA

1. En un entorno de prueba, recorre acceso, panel, filtros, fichas, incidencia, testigo y simulador con Tab y Mayús+Tab. Comprueba orden, foco visible, activación con Enter y Espacio, cierre y retorno de foco de diálogos.
2. Con NVDA y un navegador compatible, recorre encabezados, formularios, tablas, pestañas y gráficas; confirma nombres, roles, instrucciones y alternativas textuales.
3. Mantén el foco en un control mientras llega una actualización del panel. Comprueba que no salte, que los avisos se anuncien una sola vez y que los cambios importantes sean perceptibles.
4. Dicta, espera la descarga y transcripción, alcanza el límite y prueba errores y ausencia de permiso. Comprueba anuncios, cursor, selección y posibilidad de escribir.
5. Repite con zoom del 200 % y ventanas estrechas; revisa desbordamientos y contraste de todos los estados. Documenta navegador, versión, pasos y resultados sin usar datos reales.

No se han inventado resultados de NVDA, Orca, VoiceOver o TalkBack. Temporizadores, actualizaciones dinámicas, dictado, gráficas y autenticación requieren comprobación manual y con personas usuarias.
