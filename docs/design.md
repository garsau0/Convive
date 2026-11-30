# Diseño de la interfaz

> Referencia histórica de diseño, con propuestas pendientes de validar. **WCAG 2.2 AAA** (§2.5) es un objetivo de diseño.
> Para el alcance actual, consulta [las pantallas](../documentacion/funcionalidades.md) y
> [la evaluación de accesibilidad](../documentacion/evaluacion-de-accesibilidad.md).

Este documento dice **cómo se ve y cómo se comporta** la interfaz: pantallas, colores, tipografía,
tamaños, componentes y estados. No repite lo que ya está en otros sitios:

| Qué | Dónde |
|---|---|
| Qué hace cada pantalla en la entrega | [Pantallas y recorridos](../documentacion/funcionalidades.md) |
| Principios, cómo escribir, **diccionario de textos y pictogramas** | [accesibilidad.md](accesibilidad.md) |
| Reglas de diseño y guías actuales | [Pautas de diseño](accesibilidad.md#4-pulsera-del-alumno-y-su-simulador-web), [simulador](../simulator/README.md) y [accesibilidad de la entrega](../documentacion/accesibilidad.md) |
| Contrato de datos | [api/openapi.yaml](api/openapi.yaml) |

El [diccionario](accesibilidad.md#diccionario-de-la-app-usar-exactamente-estas-palabras) recoge los
textos de referencia para que una misma acción tenga el mismo nombre en todas las pantallas.

---

## 1. Carácter visual

- **Tranquilo, claro y serio.** Son adolescentes (1º y 2º de ESO): nada infantil, nada de colores
  chillones ni mascotas.
- **Predecible.** Mismo sitio, mismo tamaño, mismas palabras en todas las pantallas.
- **Mucho aire.** Pocos elementos, mucho espacio entre ellos.
- **Plano.** Sin sombras difusas, degradados ni transparencias que bajen el contraste.
- **Sin movimiento** por defecto. Sin sonido por defecto.

## 2. Tokens de diseño

Valores de partida, en píxeles CSS (en una tablet Android, 1 px CSS equivale a 1 dp). Los textos van
en `rem` para respetar el tamaño de letra del sistema. **Objetivo: WCAG 2.2 nivel AAA** en colores, tamaños y foco. Los contrastes
están **calculados** con la fórmula de WCAG 2.2 y se pueden comprobar desde la raíz:

```bash
python3 scripts/check_contrast.py
```

El script lee la tabla de §2.1 y falla si algún par no llega al mínimo. Si cambias un color, cambia
aquí el valor y vuelve a ejecutarlo.

| Qué | Mínimo nuestro | WCAG 2.2 |
|---|---|---|
| Texto (de cualquier tamaño) | **7:1** | 1.4.6 Contraste mejorado (AAA). WCAG deja 4,5:1 al texto grande; nosotros pedimos 7:1 a todo |
| Bordes, iconos, pictogramas y forma de los botones | **3:1** con lo que tienen al lado | 1.4.11 Contraste de lo que no es texto |
| Anillo de foco | **3:1** entre con foco y sin foco | 2.4.13 Apariencia del foco (AAA) |

### 2.1 Color

| Token | Valor | Uso | Contraste |
|---|---|---|---|
| `bg` | `#F6F4EF` | Fondo de pantalla (blanco roto, cansa menos que el blanco puro) | — |
| `surface` | `#FFFFFF` | Tarjetas y botones neutros | — |
| `text` | `#1F2933` | Texto principal | 13,4:1 sobre `bg` |
| `text-muted` | `#3A434C` | Texto secundario (se usa poco) | 9,2:1 sobre `bg` (7,2:1 en el peor fondo, `attn-priority`) |
| `border` | `#5F6B76` | Bordes de botones y campos | 5,0:1 sobre `bg` |
| `primary` | `#1D4E89` | "Necesito ayuda" y acciones principales | 8,4:1 con `on-action`; 7,0:1 como texto sobre `soft-help` |
| `secondary` | `#235640` | "¿Cómo estoy?" | 8,5:1 con `on-action`; 7,2:1 como texto sobre `soft-ok` |
| `urgent` | `#6B3600` | Solo "Necesito ayuda ya" (marrón oscuro, **no rojo**) | 9,8:1 con `on-action` |
| `on-action` | `#FFFFFF` | Texto e iconos sobre `primary`, `secondary` y `urgent` | — |
| `focus` | `#0B57D0` | Anillo de foco (teclado y lector) | 5,8:1 sobre `bg` |
| `soft-help` | `#E3ECF7` | Fondo suave en el estado de la petición | 12,4:1 con `text` |
| `soft-ok` | `#E2F0E9` | Fondo suave de "Gracias" y "Ya está" | 12,6:1 con `text` |
| `pause` | `#E8E6E1` | Pantalla de "Pausa" | 11,8:1 con `text` |
| `attn-watch` | `#FBE7B5` | Web: nivel "atención" | 12,1:1 con `text` |
| `attn-priority` | `#F6D3C4` | Web: nivel "atención prioritaria" | 10,6:1 con `text` |

**Reglas de color**

- **Nunca solo color.** Toda diferencia de color va acompañada de pictograma y texto (y en la web,
  de icono).
- **Las emociones no tienen color.** Las 6 emociones usan la misma tarjeta neutra: se distinguen por
  pictograma y texto. Así nadie interpreta un color como "bueno" o "malo" y no depende de cómo vea
  el color cada persona. **Excepción: el mando (§8)**, donde el color es uno de los 4 canales que
  van siempre juntos (color, pictograma, relieve y vibración).
- **El rojo no se usa en la interfaz general.** Ni en errores. "Necesito ayuda ya" se distingue por
  posición (la última), pictograma, texto y borde más grueso. Excepción exclusiva: los mapas de
  calor y su plano esquemático asociado en la web del profesorado pueden usar rojo y otros tokens
  propios según §4.5.
- **Nada de texto gris claro, ni transparencias ni opacidad** para "apagar" algo: bajan el contraste.
  Si un texto importa poco, se quita.

**Sin tema de alto contraste específico.** La paleta base se diseñó con un objetivo de 7:1 para el
texto. Quien necesite otros colores puede usar los ajustes del sistema: inversión de colores,
corrección de color y texto de alto contraste en Android; `forced-colors` en el navegador. La app y la
web **no los bloquean**. El campo `high_contrast` sigue en la API (contrato sin cambios), pero vale
siempre `false`, no se usa y la web no lo enseña. El simulador de la pulsera no ofrece un tema
adicional que iguale el color de todos los botones, para conservar esa pista visual.

**Tema oscuro.** Por defecto sigue al sistema (`prefers-color-scheme`), y en
los controles del simulador se puede fijar "Claro" u "Oscuro" (se guarda en el navegador). En el CSS
cada color va con `light-dark(claro, oscuro)` y `color-scheme` decide cuál: los tokens no se repiten. Las páginas declaran `color-scheme: light dark`
para que el navegador no las oscurezca por su cuenta (Chrome lo hace y cambia los colores). Lo usa el
simulador; la web del profesorado puede usar los mismos tokens.

| Token | Valor | Uso | Contraste |
|---|---|---|---|
| `dark-bg` | `#121519` | Fondo | — |
| `dark-surface` | `#1C2128` | Tarjetas y paneles | — |
| `dark-text` | `#F2F4F7` | Texto | 16,6:1 sobre `dark-bg` |
| `dark-text-muted` | `#C5CDD6` | Texto secundario | 11,4:1 sobre `dark-bg` |
| `dark-border` | `#8B96A3` | Bordes de paneles y campos | 6,1:1 sobre `dark-bg` |
| `dark-edge` | `#E6EAF0` | Borde de los botones del mando | 15,2:1 sobre `dark-bg` |
| `dark-focus` | `#8AB4F8` | Anillo de foco | 8,7:1 sobre `dark-bg` |
| `dark-link` | `#9CC3FF` | Enlaces | 10,2:1 sobre `dark-bg` |
| `dark-soft-help` | `#172A40` | Fondo de la petición de ayuda | 13,2:1 con `dark-text` |
| `dark-soft-ok` | `#16301F` | Fondo de "Gracias" y "Ya está" | 12,9:1 con `dark-text` |
| `dark-light-on` | `#7FD99A` | Luz encendida del botón de zona | 9,5:1 sobre `dark-surface` |

Los pictogramas y el relieve van siempre sobre una pastilla blanca, también en oscuro: los
pictogramas de ARASAAC tienen el trazo negro.

### 2.2 Tipografía

- Familia: **Atkinson Hyperlegible** (OFL, pensada para baja visión). **Servida desde la propia
  web**, no desde Google Fonts, para que funcione sin internet.
- Pesos: Regular (400) para texto, Bold (700) para botones y títulos.
- Interlineado **1,5** como mínimo y separación entre párrafos de al menos 1,5 veces el interlineado
  (1.4.8, AAA). Texto alineado a la izquierda, nunca justificado. Sin cursiva ni mayúsculas
  seguidas. Líneas de **80 caracteres como máximo** (en la web, `max-width: 70ch` en el texto).

| Estilo | Tamaño | Peso | Uso |
|---|---|---|---|
| `title` | 2 rem (32 px) | Bold | Saludo y título de pantalla |
| `button` | 1,5 rem (24 px) | Bold | Texto de los botones grandes |
| `body` | 1,25 rem (20 px) | Regular | Todo lo demás. **Nada por debajo de 20 px** |

Todo se multiplica por el tamaño de letra del sistema y por `text_scale` del perfil. Nada con altura
fija: debe verse bien al **200 %** sin cortarse.

### 2.3 Espacio y forma

| Token | Valor |
|---|---|
| Rejilla | 8 px |
| Margen de pantalla | 24 px |
| Separación entre botones | **16 px como mínimo** |
| Alto mínimo de botón principal | **72 px** (a lo ancho) |
| Cualquier otra cosa que se pulse (Pausa, Volver, Sí/No…) | **56 × 56 px como mínimo** |
| Zona de pulsación en la web del profesorado | **44 × 44 px como mínimo**, también en móvil (2.5.5, AAA) |
| Pictograma en botón | **64 px o más** |
| Radio de esquina | 16 px |
| Borde | 2 px (4 px en `urgent`) |
| Foco | 4 px, color `focus`, 2 px de separación (en la web del profesorado, 3 px o más). Rodea todo el elemento y nunca lo tapa nada (2.4.12 y 2.4.13, AAA) |

### 2.4 Movimiento, sonido y vibración

| | Por defecto | Con `reduce_motion` o `prefers-reduced-motion` |
|---|---|---|
| Transiciones de pantalla | Ninguna (corte directo) | Ninguna |
| Animaciones | Solo la de "Vamos a respirar", lenta y suave | Ninguna: versión fija |
| Sonido | **Apagado** | Apagado |
| Vibración | Corta y suave, solo para confirmar "Enviado" y "Ana viene" | Se puede desactivar en el perfil |

No hay parpadeos, sacudidas, cuentas atrás ni mensajes que se cierren solos.

### 2.5 WCAG 2.2 AAA: qué supone para nosotros

Convive toma criterios de nivel **AAA** como objetivos de diseño para mejorar la legibilidad, facilitar
la interacción con teclado o conmutador y reducir la carga de lectura en tareas como pedir ayuda o
atender un aviso. La tabla recoge las propuestas de diseño relacionadas con esos criterios. Su
validación se documenta por separado en la [evaluación de accesibilidad](../documentacion/evaluacion-de-accesibilidad.md).

| Criterio AAA | Qué pide | Propuesta de diseño |
|---|---|---|
| 1.4.6 Contraste mejorado | Texto 7:1 (4,5:1 si es grande) | Todo el texto a 7:1 o más. Lo comprueba `scripts/check_contrast.py` |
| 1.4.8 Presentación visual | Interlineado 1,5, ≤ 80 caracteres, sin justificar, colores elegibles | §2.2. Los colores se cambian con los ajustes del sistema (inversión y corrección de color en Android, `forced-colors` en la web), que no bloqueamos. Sin tema propio en el MVP (§2.1) |
| 1.4.9 Imágenes de texto | Nada de texto dentro de imágenes | Los pictogramas no llevan texto: el texto va siempre aparte, como texto real |
| 2.1.3 Teclado (sin excepción) | Todo con teclado | Web y app (con teclado físico o conmutador). Nada solo con gestos |
| 2.2.3 Sin tiempo | Ningún límite de tiempo | Sin cuentas atrás ni mensajes que se cierren solos (§2.4) |
| 2.2.4 Interrupciones | Se pueden aplazar o silenciar | Web: botón "Silenciar avisos" para los avisos normales. "Necesito ayuda ya" siempre se anuncia: es una emergencia |
| 2.2.5 y 2.2.6 Sesión | No se pierde nada al caducar la sesión, y se avisa | La app no caduca (emparejada). En la web, el profesorado no pierde lo escrito si caduca la sesión |
| 2.3.2 Tres destellos | Nada que destelle | Sin parpadeos de ningún tipo |
| 2.3.3 Animación por interacción | Se puede desactivar | Solo "Vamos a respirar" se anima; con `reduce_motion` o el ajuste del sistema, versión fija |
| 2.4.8 Ubicación | Saber dónde estás | App: título en cada pantalla. Web: menú con `aria-current="page"` y `h1` que coincide |
| 2.4.9 Propósito de los enlaces | El enlace se entiende solo | Nada de "pulsa aquí" o "ver más": el texto dice adónde va |
| 2.4.10 Encabezados de sección | Contenido dividido con títulos | Cada bloque de la web con su `h2` |
| 2.4.12 Foco no tapado | Nada tapa el foco | Sin cabeceras ni barras fijas que tapen. En la app, la barra de Pausa/Volver no se superpone |
| 2.4.13 Apariencia del foco | Contorno ≥ 2 px y 3:1 | Anillo de 4 px (simulador de la pulsera) o 3 px (web del profesorado), contraste 5,8:1 |
| 2.5.5 Tamaño del objetivo | 44 × 44 px | Simulador de la pulsera: 72 px los botones y 56 px el resto. Web del profesorado: 44 × 44 px |
| 2.5.6 Entradas a la vez | Táctil, ratón y teclado a la vez | No bloqueamos ninguna forma de entrada |
| 3.1.3, 3.1.4 y 3.1.5 Palabras, siglas y nivel de lectura | Lenguaje claro, siglas explicadas | Diccionario de [accesibilidad.md](accesibilidad.md). En la web, siglas (ESO, TEA…) con `<abbr title>` la primera vez |
| 3.2.5 Cambios a petición | Nada cambia de pantalla solo | Los estados cambian el texto, no la pantalla. El refresco de la web no mueve el foco ni el scroll |
| 3.3.5 Ayuda | Ayuda a mano | Web: frase de ayuda debajo de cada campo de formulario |
| 3.3.6 Prevención de errores | Todo se puede deshacer o revisar | App: "Ya estoy bien" cancela la petición. Web: "Resuelto" se puede deshacer; el aviso de testigo se revisa antes de enviarlo |
| 3.3.9 Autenticación mejorada | Entrar sin pruebas cognitivas | App: QR una vez, sin contraseña. Web: sin CAPTCHA, se puede pegar la contraseña y usar el gestor de contraseñas |

Si se publica material audiovisual, los subtítulos y una transcripción facilitan el acceso a su
contenido. Para el vídeo pregrabado con audio, la interpretación en lengua de signos se recoge en
el criterio 1.2.6 de WCAG (AAA).

## 3. App de la tablet (sustituida por la pulsera)

> **Propuesta sustituida:** el simulador web de la pulsera reemplazó la propuesta de app para tablet.
> Su diseño está en [§8](#8-mando-pulsera). Esta sección se deja como
> referencia de pantallas, textos y estados, por si se retoma una versión con pantalla.

### 3.1 Mapa de pantallas

```mermaid
flowchart TD
  A1["A1 Emparejar<br/>(una vez)"] --> A2
  A2["A2 Inicio<br/>Hola, Lucas"]
  A2 -->|"¿Cómo estoy?"| A3["A3 Elegir emoción<br/>(6 opciones)"]
  A3 --> G["Gracias."]
  A3 -->|"Triste · Me he enfadado · Tengo miedo"| Q["¿Quieres pedir ayuda?<br/>Sí / No"]
  Q -->|Sí| A4
  Q -->|No| A2
  G --> A2
  A2 -->|"Necesito ayuda"| A4["A4 Nivel<br/>(3 opciones)"]
  A4 -->|"solo si ask_who"| W["¿A quién avisamos?"]
  A4 --> A5["A5 Estado de la petición<br/>Enviado → lo ha visto → viene → Ya está"]
  W --> A5
  A5 --> A2
  A2 -. "siempre visible" .-> P["Pausa"]
```

Pedir ayuda son **2 toques**: "Necesito ayuda" → nivel → "Enviado". Decir cómo estoy es **1 toque**.

### 3.2 Estructura común de toda pantalla

```
┌──────────────────────────────────────────────┐
│ [‹ Volver]                          [⏸ Pausa]│  ← barra fija, mismo sitio siempre
│                                              │
│            Título (32 px, Bold)              │
│                                              │
│   contenido: ≤ 6 opciones, una cosa a la vez │
│                                              │
└──────────────────────────────────────────────┘
```

- **Pausa** arriba a la derecha y **Volver** arriba a la izquierda, siempre. En el inicio no hay
  Volver.
- Orden de lectura y de foco: título → contenido → acciones. Pausa y Volver van al **final** del
  orden de foco, para que no estorben, pero siempre accesibles.
- Orientación vertical y horizontal. En horizontal, las opciones pasan a 2 columnas; el orden de
  foco no cambia.

### 3.3 Pantallas

Todos los textos son los del diccionario. Los pictogramas, los ids de ARASAAC de
[accesibilidad.md](accesibilidad.md#diccionario-de-la-app-usar-exactamente-estas-palabras).

#### A2 · Inicio

```
┌──────────────────────────────────────────────┐
│                                     [⏸ Pausa]│
│  Hola, Lucas                                 │
│                                              │
│  ┌────────────────────────────────────────┐  │
│  │  (?)  ¿Cómo estoy?                     │  │  secondary · duda (11696)
│  └────────────────────────────────────────┘  │
│  ┌────────────────────────────────────────┐  │
│  │  (✋)  Necesito ayuda                   │  │  primary · ayuda (19524)
│  └────────────────────────────────────────┘  │
└──────────────────────────────────────────────┘
```

- Dos botones, a lo ancho, alto de al menos 72 px, **del mismo tamaño**. Nada más (ni menús ni
  ajustes).
- "Necesito ayuda" abajo: es donde llega el pulgar en una tablet y no se pulsa sin querer al
  entrar.

#### A3 · ¿Cómo estoy?

```
  ¿Cómo estoy?
  ┌────────────┐ ┌────────────┐
  │   (bien)   │ │ (regular)  │
  │    Bien    │ │  Regular   │
  └────────────┘ └────────────┘
  ┌────────────┐ ┌────────────┐
  │  (triste)  │ │ (enfadado) │
  │   Triste   │ │ Me he      │
  │            │ │ enfadado   │
  └────────────┘ └────────────┘
  ┌────────────┐ ┌────────────┐
  │  (miedo)   │ │   (duda)   │
  │Tengo miedo │ │ No lo sé   │
  └────────────┘ └────────────┘
```

- 6 tarjetas neutras (`surface`, borde `border`), pictograma de 96 px y texto de 24 px. **1 toque**
  y enseguida "Gracias.".
- Orden fijo: de mejor a peor y "No lo sé" al final. **No** se reordena nunca.
- "No lo sé" es una respuesta válida y tiene el mismo peso visual que las demás.

#### Gracias y ¿Quieres pedir ayuda?

- Tras elegir una emoción: "Gracias." con fondo `soft-ok`. No se cierra sola: se vuelve al inicio
  con un botón.
- Solo tras `bad`, `sad`, `angry` o `scared`, aparece además "¿Quieres pedir ayuda?" con **Sí** y **No**,
  del mismo tamaño y sin ninguno marcado por defecto. "Sí" lleva a A4; "No", al inicio.

#### A4 · Nivel de ayuda

```
  Necesito ayuda
  ┌────────────────────────────────────────┐
  │  (…)  No estoy a gusto                 │  primary
  └────────────────────────────────────────┘
  ┌────────────────────────────────────────┐
  │  (miedo)  Tengo miedo                  │  primary
  └────────────────────────────────────────┘
  ╔════════════════════════════════════════╗
  ║  (ayuda)  Necesito ayuda ya            ║  urgent · borde 4 px
  ╚════════════════════════════════════════╝
```

- 3 niveles de menos a más urgente, de arriba abajo. El último es distinto por **borde, color
  marrón oscuro, pictograma y posición**, no por rojo.
- Pulsar un nivel **envía** la petición (2.º toque). No hay pantalla de "¿Seguro?": un alumno en
  bloqueo no debe tener un paso más. Si se pulsa sin querer, se cancela con "Ya estoy bien".
- El pictograma de "No estoy a gusto" está **a validar** en el co-diseño.
- Si el perfil tiene `ask_who`: un paso más, "¿A quién avisamos?", con la persona de confianza
  (foto o pictograma + nombre) y "A cualquier profe" (maestra, 2456).

#### A5 · Estado de la petición

```
  ┌────────────────────────────────────────┐
  │  (foto de Ana)                         │  soft-help
  │  Ana viene.                            │
  └────────────────────────────────────────┘
  ┌────────────────────────────────────────┐
  │  (respirar)  Vamos a respirar          │
  └────────────────────────────────────────┘
  ┌────────────────────────────────────────┐
  │  (bien)  Ya estoy bien                 │
  └────────────────────────────────────────┘
```

| Estado | Texto | Visual | Vibración |
|---|---|---|---|
| `sent` | Enviado. | Pictograma o foto + texto, `soft-help` | Corta |
| `seen` | Ana lo ha visto. | Foto o pictograma de Ana | No |
| `on_the_way` | Ana viene. | Foto o pictograma de Ana, más grande | Corta |
| `resolved` | Ya está. | `soft-ok` | No |
| Sin conexión | No hay internet. Busca a Ana. | Pictograma o foto de Ana | No |

- El texto del estado va en una región viva (`role="status"`, que ya existe al cargar la página): el
  lector lo dice solo cuando cambia. Nada de mover el foco para anunciar.
- **Nunca hay un spinner solo.** Si todavía no hay respuesta, se queda "Enviado." (quieto). Sin
  "cargando…" ni cuentas atrás.
- Mientras espera, "Vamos a respirar" y "Ya estoy bien" (cancelar) están siempre disponibles.

#### Vamos a respirar

- Pictograma (34377) y una guía muy lenta. Con animaciones activas: un círculo que crece y se
  encoge despacio, sin parpadeo. Con `reduce_motion`: pasos fijos con pictograma. *Diseño por validar
  en el co-diseño.*

#### Pausa

- Pantalla `pause`, **sin texto ni pictogramas**, solo un botón grande para salir (descanso, 36109).
  Se mantiene hasta que se pulse otra vez. No hay límite de tiempo.

#### A1 · Emparejar (solo una vez)

- Una persona adulta se encargaría de escanear el QR de la tarjeta o introducir un código de 6 cifras.

#### A7 · Zona (P1)

- Tras escanear el código NaviLens de la zona, la pantalla mostraría su pictograma, su nombre (Patio,
  Pasillo, Baño…) y dónde encontrar a la persona adulta más cercana.

### 3.4 Componentes

Cada componente es HTML semántico con una clase CSS. Nada de `<div>` que se pulsan.

| Componente | HTML | Descripción | Estados |
|---|---|---|---|
| Botón grande | `<button class="big-button">` dentro de un `<form>` | A lo ancho, ≥ 72 px de alto, pictograma ≥ 64 px + texto 24 px Bold, esquinas 16 px. Variantes: `primary`, `secondary`, `urgent`, `neutral` | normal, pulsado, foco, deshabilitado |
| Emoción | `<button class="emotion">` | Tarjeta neutra con pictograma de 96 px y texto. Cuadrícula de 2 columnas | normal, pulsado, foco |
| Estado de la petición | `<div class="status-card" role="status">` | Foto o pictograma + texto | `sent`, `seen`, `on_the_way`, `resolved`, sin conexión |
| Pausa | Enlace a la pantalla de pausa (propuesta) | Arriba a la derecha, siempre visible | normal, foco |
| Volver | `<a class="back">` | Arriba a la izquierda (no en el inicio) | normal, foco |
| Pictograma | Imagen | `alt=""` si el texto ya lo dice; si va solo, `alt` con el texto del diccionario | — |
| Persona de confianza | `<button class="trusted-adult">` | Foto o pictograma y nombre | normal, seleccionada (`aria-pressed`) |

**Estados de un botón**

| Estado | Cómo se ve |
|---|---|
| Normal | Fondo del token, borde 2 px |
| Pulsado (`:active`) | Fondo un 12 % más oscuro **y** borde 4 px (no solo color) |
| Foco (`:focus-visible`) | Anillo `focus` de 4 px (`outline` con `outline-offset: 2px`) |
| Deshabilitado | **Casi no se usa.** Si hace falta, texto y fondo con contraste ≥ 7:1 (nada de gris claro) y explicación en texto. Mejor ocultarlo |

### 3.5 Variantes por perfil

El perfil lo configura el tutor/a en la web (`accessibility_profile`). El alumno no ve ajustes.

| Campo del perfil | Efecto en la interfaz |
|---|---|
| `communication_mode` | Pictograma + texto (por defecto) o solo texto |
| `text_scale` | Multiplica los tamaños de §2.2 |
| `high_contrast` | **Fuera del MVP**: siempre `false`, sin efecto (§2.1) |
| `reduce_motion` | Sin animaciones (también si el sistema lo pide) |
| `read_aloud` | Lee el texto del botón al pulsarlo (`speechSynthesis`). La web no puede saber si hay lector de pantalla: **el tutor/a no lo activa a quien usa TalkBack** |
| `vibration`, `sound` | Vibración sí/no. Sonido apagado por defecto |
| `ask_who` | Añade el paso "¿A quién avisamos?" |

### 3.6 Lector de pantalla (TalkBack con Chrome)

| Elemento | Etiqueta que lee |
|---|---|
| Botón grande | El texto del botón, sin decir "pictograma". Ej.: "Necesito ayuda, botón" |
| Emoción | "Triste, botón" |
| Estado de la petición | "Ana viene" (región viva) |
| Pictograma decorativo | Nada (`alt=""`) |
| Pausa | "Pausa, enlace" |

## 4. Web del profesorado (Blade + Livewire)

Misma paleta y tipografía que el simulador de la pulsera, y el mismo objetivo **AAA** (§2.5), con estas diferencias: el
texto base es de **18 px o más** (nunca menos de 16 px), la zona de pulsación es de **44 × 44 px o
más** y hay más información por pantalla, pero siempre bien jerarquizada.

- Los colores salen de variables CSS con los nombres de §2.1 (`--primary`, `--text-muted`…). Nada de
  colores escritos a mano en las vistas: así el script de contraste vale también para la web.
  Los mapas de calor pueden usar tokens CSS adicionales según §4.5.
- Respeta el modo de colores forzados del sistema (`@media (forced-colors: active)`): bordes y foco
  siguen viéndose.
- Para revisar cambios en la interfaz web: axe DevTools con las reglas **AAA** activadas (incluye
  `color-contrast-enhanced`) y Lighthouse.

### 4.1 Layout

```
┌───────────────────────────────────────────────────────┐
│ Saltar al contenido                                   │
│ [Logo/nombre]   Avisos · Alumnado · Zonas · Aules     │  <nav>
├───────────────────────────────────────────────────────┤
│ <h1> Avisos                                           │
│ <main>                                                │
└───────────────────────────────────────────────────────┘
```

- `header` / `nav` / `main` / `footer`, un solo `h1` por página. Pie con la atribución de ARASAAC.
- Zoom al 200 % y ancho de 320 px sin scroll horizontal.

### 4.2 Pantallas clave

| Pantalla | Diseño |
|---|---|
| **W2 Avisos en vivo** | Lista de tarjetas, una por petición: alumno, zona (pictograma + texto), nivel, hora y botones **"Voy yo"** y **"Resuelto"**. Orden: `urgent` primero. Contenedor `aria-live="polite"` y `role="alert"` solo para "Necesito ayuda ya". El refresco (`wire:poll.3s`) **no mueve el foco** |
| **W3 Guardia** (`/guardia`, móvil) | Una tarjeta por aviso, muy grande. Botón "Voy yo" ocupa todo el ancho |
| **W4 Ficha del alumno** | Cabecera con nombre y nivel de atención. Línea de tiempo vertical. Tabla de emociones por momento. Bloque "Actividad en Aules" |
| **W5 Señales** | Lista ordenada por atención. Cada fila: icono + texto del nivel + motivos en lenguaje claro |
| **W9 Zonas calientes** | Mapa de calor con paletas específicas por tema (§4.5) **más tabla equivalente** (obligatoria) |
| **T1 Testigo** (público) | Pasos cortos con pictogramas, sin cuenta, "Gracias. Una persona adulta lo va a revisar." |

### 4.3 Nivel de atención (componente)

| Nivel | Icono | Texto | Fondo | Nunca solo color |
|---|---|---|---|---|
| `none` | círculo vacío | Sin señales | `surface` | ✓ |
| `watch` | ojo | Atención | `attn-watch` | ✓ |
| `priority` | exclamación en triángulo | Atención prioritaria | `attn-priority` | ✓ |

Debajo, los motivos en frase corta ("Ha marcado 'Triste' o 'Tengo miedo' después del recreo 4 de los
últimos 5 días."). Nunca etiqueta al alumno como "víctima": solo "conviene mirar".

### 4.4 Formularios y tablas

- `label` en cada campo. Opciones con pictograma = `radio` dentro de `fieldset` y `legend`.
- Errores junto al campo y enlazados con `aria-describedby`. Sin rojo: icono + texto + borde grueso.
- Tablas con `caption` y `th scope`. Cada gráfico tiene su tabla equivalente.
- Foco visible de 3 px como mínimo, color `focus` (5,8:1), que rodee todo el elemento (2.4.13,
  AAA). `prefers-reduced-motion` respetado.

### 4.5 Paleta específica de los mapas de calor

Excepción a la paleta corporativa y a la prohibición de rojo de §2.1, limitada a los mapas de calor
y su plano esquemático asociado en la web del profesorado. Se autorizan tokens CSS propios con verdes,
amarillos, naranjas y rojos.
Esta excepción no cambia los colores de la pulsera, el simulador, los errores, las emociones,
las acciones urgentes ni los demás componentes de la interfaz.

- Cinco niveles existentes: cero (gris neutro), bajo (verde), medio (amarillo), alto (naranja) y
  máximo intervalo (rojo). Conservar los cuatro intervalos relativos al máximo, sin cambiar los cálculos.
- Paletas independientes para modo claro y oscuro, con colores sólidos, luminosidades y saturaciones
  diferenciadas. Rojo representa frecuencia o intensidad, no gravedad ni urgencia.
- Mantener el objetivo de 7:1 para todo el texto y 3:1 para los elementos gráficos necesarios para
  interpretar los datos; comprobar los pares efectivos de texto, fondo y bordes de cada tema.
- Considerar protanopía, deuteranopía, tritanopía y visión monocromática. No depender solo del matiz:
  conservar valores numéricos visibles, leyenda con rangos reales, separadores y tabla equivalente.
- Respetar `forced-colors`, la semántica de las tablas y las mejoras de teclado y responsive.
- Centralizar los nuevos colores en tokens específicos (por ejemplo, `--heatmap-*`) y documentar aquí
  sus valores definitivos y contrastes calculados para ambos temas cuando se implementen.
- Diferenciar los cálculos de contraste de la validación perceptiva con usuarios o simulaciones.
  No declarar conformidad AAA ni compatibilidad universal con el daltonismo sin evidencia.

La tabla de zonas y su plano esquemático utilizan estos pares sólidos; el borde coincide con el texto de cada nivel.
El contraste indicado es texto o borde frente al fondo de la celda, calculado con luminancia WCAG.
La etiqueta N0–N4 acompaña al recuento y se repite en la leyenda.

| Nivel | Claro: fondo / texto y borde | Contraste | Oscuro: fondo / texto y borde | Contraste |
|---|---|---:|---|---:|
| 0 | `#D4D6D8` / `#111111` | 12,96:1 | `#A3AAB2` / `#101820` | 7,63:1 |
| 1 | `#88C99A` / `#102016` | 8,76:1 | `#5CBF80` / `#081A0E` | 7,92:1 |
| 2 | `#F2DB59` / `#211A00` | 12,42:1 | `#D5BF45` / `#1C1700` | 9,70:1 |
| 3 | `#E99342` / `#251300` | 7,44:1 | `#ED994F` / `#211000` | 8,14:1 |
| 4 | `#A51D2D` / `#FFFFFF` | 7,46:1 | `#A31E30` / `#FFFFFF` | 7,54:1 |

## 5. Código de ejemplo: tokens en CSS

Los valores son los de §2. El simulador ya los usa (`simulator/css/styles.css`) y la web del
profesorado tiene que usar las mismas variables.

```css
:root {
  --bg: #F6F4EF;
  --surface: #FFFFFF;
  --text: #1F2933;
  --text-muted: #3A434C;
  --border: #5F6B76;
  --primary: #1D4E89;
  --secondary: #235640;
  --urgent: #6B3600;
  --on-action: #FFFFFF;
  --focus: #0B57D0;
  --soft-help: #E3ECF7;
  --soft-ok: #E2F0E9;
  --pause: #E8E6E1;

  --gap: 16px;
  --screen-margin: 24px;
  --button-min-height: 72px;
  --min-target: 56px;   /* Pausa, Volver, Sí/No… */
  --pictogram: 64px;
  --radius: 16px;
}

html { font-size: calc(100% * var(--text-scale, 1)); }   /* text_scale del perfil */
body { font: 1.25rem/1.5 "Atkinson Hyperlegible", system-ui, sans-serif; color: var(--text); background: var(--bg); }

.big-button {
  display: flex; align-items: center; gap: var(--gap);
  width: 100%; min-height: var(--button-min-height);
  border: 2px solid transparent; border-radius: var(--radius);
  font-size: 1.5rem; font-weight: 700; color: var(--on-action);
}
.big-button:focus-visible { outline: 4px solid var(--focus); outline-offset: 2px; }

@media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } }
```

Los colores generales salen **solo** de estas variables, con la excepción de los tokens propios
de los mapas de calor (§4.5), cuyos pares de contraste también deben comprobarse y documentarse.
`scripts/check_contrast.py` comprueba la tabla de §2.1 y
`simulator/test/contrast.test.js` y axe DevTools comprueban la página ya pintada ([accesibilidad.md](accesibilidad.md#tests)).
Nada de alturas fijas en textos.

## 6. Checklist de diseño por pantalla

Comprobaciones de diseño para pantallas del simulador y de la web del profesorado:

- [ ] Una sola cosa por pantalla y 6 opciones como máximo.
- [ ] Textos y pictogramas del diccionario. Nada inventado.
- [ ] Pictograma y texto juntos (según `communication_mode`).
- [ ] Botones principales ≥ 72 px de alto y el resto ≥ 56 × 56 px, con ≥ 16 px entre ellos. Texto ≥ 1,25 rem (20 px).
- [ ] Solo colores de los tokens de §2.1 o de la excepción de mapas de calor (§4.5). Contraste
      **7:1** en texto y 3:1 en los elementos gráficos necesarios, bordes, iconos y foco
      (`python3 scripts/check_contrast.py` en verde para los tokens generales; comprobar y documentar
      también los pares nuevos del mapa).
- [ ] Interlineado 1,5 y foco de 4 px que rodea todo el elemento.
- [ ] Nada depende solo del color. Sin rojo, excepto en los mapas de calor de §4.5.
- [ ] "Pausa" y "Volver" en su sitio.
- [ ] Sin animaciones, sonido, límites de tiempo ni mensajes que se cierren solos (salvo lo permitido
      en §2.4).
- [ ] Al 200 % de tamaño de letra nada se corta.
- [ ] HTML semántico: `<main>`, un `<h1>`, `<button>` para acciones. Sin `<div>` que se pulsan.
- [ ] Probado con TalkBack (Chrome) o NVDA, y con axe DevTools con las reglas AAA.

## 7. Pendiente de decidir o validar

- [ ] **Paleta y tipografía**: comprobar con personas usuarias si los textos y las acciones se distinguen
      en distintos tamaños y condiciones de visión.
- [ ] **Pictograma de "No estoy a gusto"**: está "a validar" en el diccionario.
- [x] **Tema oscuro**: automático según el sistema (tokens `dark-*` de §2.1), de momento en el
      simulador. Sin tema de alto contraste.
- [ ] **Textos nuevos que habría que añadir al diccionario** antes de usarlos: "Volver", textos de
      emparejar (A1) y "el adulto más cercano está en…" (A7).
- [ ] **"Vamos a respirar"**: ¿guía animada o solo pasos fijos? Probar con usuarios.
- **Lenguaje de la interfaz:** las pantallas hablan de bienestar y ayuda para que el alumnado pueda
  comunicar malestar sin tener que calificar lo sucedido.
- [ ] **Licencia de ARASAAC**: es no comercial. Véanse los [créditos y licencias](../README.md#créditos-y-licencias).

## 8. Mando (pulsera)

> Propuesta de dispositivo físico. Simulador en [`simulator/`](../simulator/README.md).

Una pulsera con **4 botones**, sin pantalla, que solo funciona con el wifi del centro. Al pulsar,
el alumno recibe la respuesta por **4 canales a la vez**. Nunca depende de uno solo: quien no ve el
color tiene el relieve y la vibración, y quien no distingue el relieve tiene el pictograma y el color.

**Relieve y no braille.** En un botón pequeño no cabe una palabra en braille legible, y muchos
alumnos no leen braille. Cada botón lleva un símbolo sencillo que se distingue con el dedo.

### 8.1 Botones

Orden fijo, de arriba abajo (en la pulsera, de un extremo al otro). "Necesito ayuda" va el último,
con un borde doble y una forma de relieve distinta, para encontrarlo también al tacto.

| Botón | Color | Pictograma | Relieve | Vibración | Qué hace |
|---|---|---|---|---|---|
| **Bien** | Celeste (`mando-good`) | bien (5397) | 1 punto | 1 pulso corto (150 ms) | Check-in `good` |
| **Regular** | Amarillo (`mando-okay`) | estoy regular (37183) | 2 puntos | 2 pulsos cortos | Check-in `okay` |
| **Mal** | Naranja oscuro (`mando-bad`) | mal (5504) | 3 puntos | 1 pulso largo (600 ms) | Check-in `bad` y etiqueta "Si quieres ayuda" sobre "Necesito ayuda" |
| **Necesito ayuda** | Azul (`mando-help`) | ayuda (19524) | 1 anillo grande (círculo hueco) | 3 pulsos medios | Petición de ayuda, `source: button` |

**Colores del mando** (los comprueba `scripts/check_contrast.py`, como los de §2.1). Mismo objetivo
**AAA**: el texto de cada botón llega a 7:1.

| Token | Valor | Uso | Contraste |
|---|---|---|---|
| `mando-good` | `#8FD3F2` | Botón "Bien" (celeste) | 9,0:1 con `text` |
| `mando-okay` | `#FFD447` | Botón "Regular" (amarillo) | 10,4:1 con `text` |
| `mando-bad` | `#8A3B00` | Botón "Mal" (naranja oscuro, no rojo) | 7,8:1 con `on-action` |
| `mando-help` | `#1D4E89` | Botón "Necesito ayuda" (mismo azul que `primary`) | 8,4:1 con `on-action` |
| `mando-edge` | `#1F2933` | Borde de 4 px de todos los botones del mando | 13,4:1 sobre `bg`; 9,0:1 con `mando-good`; 10,4:1 con `mando-okay` |

**Por qué estos colores.** «Bien» y «Regular» podían confundirse en la paleta anterior. Los cuatro
botones se separan por **claro/oscuro** (Bien y Regular claros; Mal y Ayuda oscuros) y por el eje
**azul/amarillo**, que es el que se conserva con el daltonismo más común (rojo-verde). Simulado con
las matrices de Machado (2009): la menor diferencia entre dos botones es ΔE 48-54 con visión normal,
protanopía, deuteranopía y tritanopía. Con la paleta anterior (verde, ámbar, marrón y azul) bajaba a
29 (protanopía) y 10 (tritanopía).

- **Relieve:** 1, 2 y 3 puntos se cuentan con el dedo y van de mejor a peor. El anillo es otra
  forma, para que "Necesito ayuda" no se confunda con ninguno.
- **Sin rojo**, también aquí. "Mal" es marrón y "Necesito ayuda", azul, como en la app.
- Todos los botones llevan el **borde `mando-edge` de 4 px**. El celeste y el amarillo por sí solos no
  llegan a 3:1 con el fondo claro: la forma del botón la da el borde. En el tema oscuro, el borde es
  `dark-edge` y pasa al revés con el naranja y el azul.
- Tras "Mal", aparece una etiqueta **"Si quieres ayuda"** encima de "Necesito ayuda" (fija, sin
  parpadear) hasta que se pulsa otro botón, y el lector oye **"Gracias. Si quieres ayuda, pulsa
  «Necesito ayuda»."**. No es una pregunta de Sí/No ni un anillo, porque **el foco no se mueve**
  para que un segundo Enter sobre "Mal" no mande ayuda urgente sin querer.
- El **texto de los 4 botones es negro sobre una pastilla blanca** (14,8:1), como el pictograma y el
  relieve: mismo color de texto en todos sin cambiar los colores.
- Al pulsar "Necesito ayuda", **el foco se queda en el botón**. El lector dice el
  estado ("Enviado.") y, cuando termina, una región educada (`aria-live="polite"`) avisa: **"Debajo
  está el botón «Ya estoy bien»."**. Con un Tab se llega a él. Pulsar otra vez "Necesito ayuda" no crea
  otra petición, y el foco nunca salta a "Ya estoy bien": un Enter de los nervios no cancela nada.

### 8.2 Respuesta de la petición de ayuda

Sin pantalla, el alumno sabe qué pasa por la vibración. Son patrones distintos de los de los botones.

| Estado | Vibración | En el simulador |
|---|---|---|
| `sent` | La del botón (3 pulsos medios) | "Enviado." |
| `seen` | 2 pulsos muy cortos | "Ana lo ha visto." |
| `on_the_way` | 3 pulsos que van creciendo | "Ana viene." |
| `resolved` o cancelada | 4 toques rápidos | "Ya está." |
| Sin conexión | Ninguna | "No hay internet. Busca a Ana." |

### 8.3 Anti-saturación

| Botón | Regla | Qué nota el alumno |
|---|---|---|
| Bien, Regular, Mal | No se manda si repite **la misma emoción** en menos de **2 minutos**, ni más de **5 cada 10 minutos**. Cambiar de emoción sí se manda | Lo mismo de siempre ("Gracias." y su vibración): no se le castiga |
| Necesito ayuda | **Nunca se bloquea.** Con una petición abierta no se crea otra: la pulsera le recuerda cómo va. Al cerrarse, puede volver a pedir | La vibración del estado actual (por ejemplo, "viene") |

El diseño exploró agrupar en el servidor las peticiones repetidas de un mismo alumno (un solo aviso
con «ha pedido ayuda 3 veces en 10 minutos»). Los límites del simulador están en
`simulator/js/config.js` (`CHECKIN_LIMITS`).

### 8.4 Decisiones del mando

- [x] **La pulsera sustituye a la propuesta de app para tablet** en el diseño.
- [x] **Nivel del botón de ayuda: `urgent`.** Va a su persona de confianza principal, lo ve todo el
      profesorado y avisa a la guardia; atiende quien pulsa antes "Voy yo".
- [x] **"Mal" en la API**: `bad` añadido al enum `Emotion`.
- [x] **Testigos**: en la demo, el canal anónimo (T1). En el diseño, puntos de aviso fijos en
      las zonas como siguiente paso. El botón "testigo" no va en la pulsera porque dejaría de ser
      anónimo.
- [ ] **Cancelar en la pulsera real**: en el simulador hay un botón "Ya estoy bien". En la pulsera
      habría que decidir cómo (por ejemplo, mantener pulsado "Bien").
- [ ] **`ask_who`** no cabe en la pulsera: siempre se avisa a la persona de confianza principal.
- [x] **Pictograma de "Regular"**: cambiado al 37183 ("estoy regular"). El 28027 era "regular la
      temperatura".
- [ ] **Validar colores, patrones de vibración y símbolos en relieve** con personas usuarias y
       especialistas en accesibilidad.
- **Código de prueba**: consulta el [emparejamiento en la instalación sintética](../INSTALACION.md#3-abrir-y-comprobar) para distinguir los dos modos.

## 9. Botón de zona (testigos)

> Propuesta de dispositivo fijo. Simulador en
> [`simulator/zona.html`](../simulator/zona.html). En el MVP se usa `/mando/zone-alerts` para el pulsador independiente y Livewire para el simulador integrado; la vía original con clave permanece bajo `/api/v1`. Para el comportamiento vigente, véase [Pulsadores de zona](../documentacion/simulador.md#pulsadores-de-zona).

Un pulsador fijo en la pared de cada zona (patio, pasillos, baños, entrada). Lo puede pulsar
cualquiera: un testigo, la propia víctima o un alumno sin pulsera. **Alarma silenciosa**: en la zona
no suena nada, para no delatar a quien pulsa; avisa a todo el profesorado y a la guardia de que algo
pasa ahí. **Anónimo**: el botón es de la zona, no de una persona.

### 9.1 Cómo es

| Elemento | Diseño |
|---|---|
| Botón | Redondo y grande (280 px en el simulador; en la pared, unos 8 cm), azul `mando-help` con borde doble `mando-edge`. Pictograma ayuda (19524), texto "Avisar" (8,4:1) y el **anillo en relieve**, el mismo símbolo de ayuda que la pulsera |
| Debajo | "Si ves que molestan a alguien" (diccionario) |
| Confirmación | Luz verde (`secondary`, 8,5:1 con `surface`; `dark-light-on` en oscuro) **junto a** "Aviso enviado." y una vibración suave bajo el dedo. Nunca solo la luz |
| Sin conexión | "No funciona. Busca a un profe." y la luz apagada |
| Sonido | **Ninguno**, nunca |

### 9.2 Comportamiento

| Situación | Qué pasa |
|---|---|
| Primera pulsación | Aviso nuevo en el panel: "Aviso de testigo en Patio: pista trasera" |
| Doble toque (menos de 3 s) | Cuenta como una. Se confirma igual |
| Más pulsaciones dentro de dos minutos, si el aviso sigue abierto | El servidor las suma al mismo aviso; el recuento no determina la urgencia. |
| Envío sin confirmar | El simulador informa de que no hay confirmación; la persona debe buscar a un adulto. |

### 9.3 Consideraciones para un centro educativo

- **Dónde**: zonas sin adulto cerca (pista trasera, entrada de los baños, final de pasillos), a una
  altura alcanzable desde una silla de ruedas (90-120 cm). Mejor en sitios de paso, donde pulsar no
  llame la atención. Validarlo con orientación.
- **Tapa abatible**, como en las alarmas de incendios, para que no se pulse sin querer.
- **Sin cámara ni micrófono**: solo zona y hora.
- Una zona con muchos avisos, aunque alguno sea una broma, ya es una señal para el centro (zonas
  calientes, W9).

### 9.4 Pendiente

- El endpoint y los avisos de zona se describen en la [guía del simulador](../documentacion/simulador.md).
- [ ] Validar con orientación dónde se ponen y si el texto "Si ves que molestan a alguien" se entiende.
