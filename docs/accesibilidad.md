# Accesibilidad

> Referencia histórica de diseño y diccionario de textos. Incluye propuestas de la etapa de diseño
> para tablet y no define el alcance de la implementación. Las medidas comprobadas y sus límites se
> describen en [Accesibilidad de la entrega](../documentacion/accesibilidad.md).

La accesibilidad facilita que el alumnado pueda pedir ayuda y que el equipo educativo pueda
responder con menos barreras:

- **Alumnado:** opciones previsibles, lenguaje claro y señales fáciles de distinguir para atender
  necesidades **cognitivas**, **sensoriales** y **emocionales**, también en momentos de estrés.
- **Equipo educativo:** navegación por **teclado**, compatibilidad con **lectores de pantalla** y
  controles legibles para consultar y atender avisos.

Referencias técnicas: **WCAG 2.2**, con [objetivos de diseño de nivel AAA](design.md#25-wcag-22-aaa-qué-supone-para-nosotros);
EN 301 549; la guía COGA del W3C («Making Content Usable for People with Cognitive and Learning
Disabilities»); y la norma de Lectura Fácil UNE 153101 EX.

## 1. Principios (no negociables)

1. **Una cosa por pantalla.** Máximo 6 opciones. Si hay más, se divide en pasos.
2. **Pictograma + texto siempre juntos.** Nunca solo un icono, nunca solo un color.
3. **Siempre igual.** Los mismos botones en el mismo sitio en todas las pantallas ("Volver" y
   "Pausa" siempre en el mismo lugar). Las mismas palabras para lo mismo.
4. **Pocos pasos.** Pedir ayuda: **2 toques** hasta "Enviado". Decir cómo estoy: 1 toque.
5. **Saber siempre qué ha pasado.** Después de cada acción, confirmación clara con pictograma
   ("Enviado", "Guardado"). Nada desaparece solo.
6. **Sin prisas.** Sin límites de tiempo, sin mensajes que se cierran solos, sin cuentas atrás.
7. **Calma.** Sin rojo parpadeante, sin sirenas, sin animaciones bruscas. Sonido apagado por
   defecto. Botón "Pausa" siempre visible.
8. **No infantil.** Son adolescentes. Nada de dibujos de bebés, colores chillones ni tono de
   guardería.
9. **Literal.** Sin metáforas, ironía ni dobles sentidos: muchas personas con TEA entienden el
   lenguaje al pie de la letra.
10. **El alumno elige.** Cómo comunicarse (pictos, texto, voz), a quién acudir y si quiere contar
    más. Nada es obligatorio salvo lo mínimo. Lo elige **con su tutor/a, una vez**, no cada vez
    que pide ayuda.
11. **Nada que configurar ni que recordar.** El alumno no ve ajustes, menús ni contraseñas. El
    perfil lo configura el tutor/a en la web; la pulsera se empareja una vez con un código.
12. **Los otros sistemas no se ven.** Los datos de Aules (o ITACA) se usan por detrás. El alumno
    nunca navega por Aules: su interfaz no está pensada para él.

## 2. Cómo escribir los textos

Para la app del alumno (más estricto) y para la web.

| Regla | Bien | Mal |
|---|---|---|
| Frases cortas (app: ≤ 8 palabras; web: ≤ 20) | "Ana viene." | "Tu solicitud ha sido recibida y un docente acudirá en breve." |
| Segunda persona, voz activa, presente | "Pulsa aquí para pedir ayuda." | "La ayuda puede ser solicitada pulsando…" |
| Palabras de uso diario | "Pedir ayuda" | "Solicitar asistencia" |
| En positivo | "Puedes pedir ayuda cuando quieras." | "No dudes en no quedarte callado." |
| Números con cifras | "3 veces" | "tres veces" |
| Sin culpa en los errores | "No hay internet. Busca a Ana." | "Error: has perdido la conexión." |
| Sin género cuando se pueda (usar verbos) | "No estoy a gusto", "Me he enfadado" | "Estoy incómodo/a", "Enfadado/a" |
| Sin siglas ni jerga | "Persona adulta del centro" | "Personal docente / PAS" |

### Diccionario de la app (usar exactamente estas palabras)

| Concepto | Texto en la app | Pictograma ARASAAC (id) |
|---|---|---|
| Saludo en el inicio | Hola, Lucas | — |
| Check-in | ¿Cómo estoy? | duda (11696) |
| `good` | Bien | bien (5397) |
| `okay` | Regular | estoy regular (37183). Sustituye al 28027, que en ARASAAC es "regular la temperatura" |
| `bad` (botón "Mal" del mando) | Mal | mal (5504) |
| `sad` | Triste | triste (2606) |
| `angry` | Me he enfadado | enfadado (2374) |
| `scared` | Tengo miedo | miedo (10261) |
| `dont_know` | No lo sé | duda (11696) |
| Después de una emoción | Gracias. | — |
| Después de una emoción negativa (app de la tablet, en pausa) | ¿Quieres pedir ayuda? | ayuda (19524) |
| Pulsera, después de "Mal" (el foco no se mueve: no es una pregunta de Sí/No) | Gracias. Si quieres ayuda, pulsa «Necesito ayuda». | — |
| Pulsera, etiqueta encima de "Necesito ayuda" tras "Mal" | Si quieres ayuda | — |
| Pulsera, tras pedir ayuda (aviso para el lector) | Debajo está el botón «Ya estoy bien». | — |
| Respuestas | Sí / No | — |
| Pedir ayuda | Necesito ayuda | ayuda (19524) |
| `uncomfortable` | No estoy a gusto | a validar |
| `scared` (nivel) | Tengo miedo | miedo (10261) |
| `urgent` | Necesito ayuda ya | ayuda (19524) |
| Solo si el perfil lo pide (`ask_who`) | ¿A quién avisamos? | — |
| Opción de `ask_who` | A cualquier profe | maestra (2456) |
| `sent` | Enviado. | — |
| `seen` | Ana lo ha visto. | pictograma o foto de Ana |
| `on_the_way` | Ana viene. | pictograma o foto de Ana |
| `resolved` | Ya está. | — |
| Patio | Patio | recreo/patio (6204) |
| Pasillo | Pasillo | pasillo (16315) |
| Baño | Baño | cuarto de baño (6929) |
| Comedor | Comedor | comedor (5970) |
| Clase | Clase | aula (5913) |
| Entrada | Entrada | entrada (11254) |
| Biblioteca | Biblioteca | biblioteca (6063) |
| Conserjería | Conserjería | conserje (2353) |
| Respirar | Vamos a respirar | respirar (34377) |
| Pausa | Pausa | descanso (36109) |
| Cancelar petición | Ya estoy bien | bien (5397) |
| Sin conexión | No hay internet. Busca a Ana. | pictograma o foto de Ana |
| Agenda (P2) | Mi día | agenda (5898) |
| Botón de zona (testigos) | Avisar | ayuda (19524) |
| Botón de zona, debajo del botón | Si ves que molestan a alguien | — |
| Botón de zona, después de pulsar | Aviso enviado. | — |
| Botón de zona sin conexión | No funciona. Busca a un profe. | — |

Los pictogramas son una **primera propuesta** pendiente de validar con personas usuarias.
Un mismo concepto, siempre el mismo pictograma.

## 3. Pictogramas (ARASAAC)

- Buscar: `https://api.arasaac.org/v1/pictograms/es/search/<palabra>`
- Imagen: `https://static.arasaac.org/pictograms/<id>/<id>_500.png`
- En el simulador, **descargarlos en el repo** (`simulator/assets/pictogramas/`), no cargarlos de internet:
  así funcionan sin conexión y se ven siempre iguales.
- Atribución obligatoria en los materiales que utilicen los pictogramas:

  > Autor pictogramas: Sergio Palao. Origen: ARASAAC (http://www.arasaac.org). Licencia: CC (BY-NC-SA).
  > Propiedad: Gobierno de Aragón (España).

- La licencia es **no comercial**. Para un uso comercial se requiere autorización.

## 4. Pulsera del alumno y su simulador web

La interfaz del alumno es la **pulsera** de 4 botones, representada en el [simulador web](../simulator/README.md).
Diseño en [design.md §8](design.md#8-mando-pulsera).

### La pulsera

- **4 canales a la vez** en cada botón: color, pictograma, relieve (1, 2 y 3 puntos y un anillo) y
  vibración. Nunca depende de uno solo.
- **Sin pantalla**: la respuesta a "Necesito ayuda" llega por patrones de vibración distintos
  (enviado, lo ha visto, viene, ya está).
- **Colores tranquilos**, sin rojo: "Mal" es marrón y "Necesito ayuda", azul. Todos los botones con el
  borde `mando-edge` de 4 px.
- **Anti-saturación:** el diseño limita los registros emocionales repetidos. Mientras hay una solicitud
  abierta, otra pulsación de «Necesito ayuda» reutiliza esa solicitud. Véase la [guía del mando](../documentacion/simulador.md).

### El simulador (web)

| Qué | Cómo |
|---|---|
| Estructura | `<html lang="es">`, `<main>`, títulos `<h1>`. Cada botón es un `<button>` con su texto visible |
| Estado de la petición ("Ana viene") | Texto dentro de `role="status"`: el lector lo dice solo cuando cambia, sin mover el foco |
| Colores | Solo los tokens de [design.md](design.md#21-color) (§2.1 y §8.1). Texto a 7:1 o más (AAA); lo comprueban `python3 scripts/check_contrast.py` y `simulator/test/contrast.test.js` |
| Tamaños | Botones de la pulsera de 72 px de alto o más; lo demás que se pulse, 56 × 56 px como mínimo. Texto de 20 px como mínimo, multiplicado por `text_scale` |
| Foco | Contorno de 4 px en color `focus`, con 2 px de separación |
| Movimiento | Sin animaciones ni transiciones; se respeta `prefers-reduced-motion` |
| Vibración | La del navegador (Chrome de Android); en iPhone no vibra y el simulador dice por qué |
| Perfil | Interruptores de prueba (contraste, solo texto, vibración, tamaño 100-200 %). En la realidad lo configura el tutor/a |

### Tests

- `cd simulator && npm test`: relieve, vibración, API, cola sin conexión y contraste.
- Para la revisión manual: NVDA y TalkBack, axe DevTools con las reglas AAA activadas, texto al 200 % y la
  vibración en varios Android.

## 5. Web del profesorado (Blade + Livewire)

| Qué | Cómo |
|---|---|
| Idioma | `<html lang="es">` |
| Estructura | `header`, `nav`, `main`, `footer`. Un `h1` por página, títulos en orden. Enlace "Saltar al contenido" |
| Formularios | `label` en cada campo. Opciones con pictograma = `radio` dentro de `fieldset` + `legend`. Errores junto al campo y enlazados con `aria-describedby` |
| Avisos en vivo | Contenedor `aria-live="polite"` que anuncia solo los avisos **nuevos** ("Nuevo aviso: Lucas, patio, tengo miedo"). Para "Necesito ayuda ya", `role="alert"`. No anunciar en cada refresco |
| Livewire | `wire:poll.3s` en la lista. Que el refresco **no mueva el foco** ni el scroll. Después de "Voy yo", el foco se queda en el aviso y se anuncia el cambio |
| Nivel de atención | Icono + texto ("Atención prioritaria") además del color |
| Tablas de datos | `caption`, `th` con `scope`. Cada gráfico tiene su tabla equivalente |
| Teclado | Todo usable con Tab, Enter y Espacio. Foco siempre visible (contorno de 3 px como mínimo, color `focus`, que nada lo tape) |
| Tamaño de los objetivos | 44 × 44 px como mínimo (AAA, 2.5.5) |
| Contraste | Texto 7:1 como mínimo (AAA, 1.4.6). Colores solo con variables CSS de los tokens de [design.md](design.md#21-color) |
| Interrupciones | Botón "Silenciar avisos" para los avisos normales (AAA, 2.2.4). "Necesito ayuda ya" siempre se anuncia |
| Zoom | Usable al 200 % y con ancho de 320 px (reflow) |
| Movimiento | Respetar `prefers-reduced-motion` |
| Vista de guardia (`/guardia`) | Botones grandes, un aviso por tarjeta. Vibración con `navigator.vibrate` solo si el profe la activa |

## 6. Cómo comprobar la accesibilidad de la interfaz

1. **Teclado**: recorrer todo con Tab sin ratón (simulador y web del profesorado).
2. **Lector de pantalla**:
   - Web: NVDA (gratis, Windows) con Chrome o Firefox. Atajo: `Ctrl + Alt + N`.
   - Simulador de la pulsera en el móvil: TalkBack con Chrome (Ajustes → Accesibilidad → TalkBack).
3. **Automático**: `npm test` en `simulator/` ([§4](#tests)); axe DevTools con las reglas AAA
   activadas, o Lighthouse, en las dos webs. Colores: `python3 scripts/check_contrast.py`.
4. **Texto grande**: tamaño de letra del sistema al máximo y zoom del navegador al 200 %.
5. **Lectura**: leer los textos en voz alta. Si alguno cuesta, se reescribe.

El [recorrido de demostración](../DEMOSTRACION.md) incluye observaciones con teclado, diferentes temas y lector de pantalla.
