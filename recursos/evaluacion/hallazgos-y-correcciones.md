# Hallazgos y correcciones

Las cifras son asociaciones con pruebas, que pueden solaparse. Las ocurrencias de nodos se repiten entre ejecuciones, temas y resoluciones.

## A11Y-001 — Identidad

El enlace `.account-identity` de `backend/resources/views/layouts/app/sidebar.blade.php` tenía un nombre accesible que no incluía todo el texto visible. Axe notificó `label-content-name-mismatch` en 89 pruebas de E0 y E1; cero en E2 y E3. WCAG relacionado: 2.5.3, etiqueta en el nombre. Podía dificultar la activación por voz. Se conservó texto de nombre y rol y destino; se eliminó el `aria-label` que sustituía el texto y se añadió contexto accesible. Falta verificar nombre, rol y activación mediante NVDA y voz.

## A11Y-002 — Paginación

La regla `aria-prohibited-attr` detectó ocho ocurrencias en E0 en paginación de alumnado; ninguna en E1–E3. Relación: WCAG 4.1.2. Las intervenciones contemplaron semántica, página actual, controles anterior/siguiente, anuncio y foco. Una semántica incorrecta puede confundir tecnologías de asistencia. La desaparición automática no demuestra que el anuncio o la gestión de foco funcionen universalmente: faltan NVDA y teclado.

## A11Y-003 — Contraste de ajustes

En perfil y apariencia, claro y cuatro resoluciones, axe detectó en E0 y E1 16 ocurrencias en ocho pruebas: texto `#71717b` sobre `#f6f4ef`, 4,39:1, 14 px y peso normal, frente al umbral AA de 4,5:1. Relación: WCAG 1.4.3; puede dificultar la lectura. Se aplicaron estilos locales con tokens semánticos, subrayado del actual y foco conservado. En E2 y E3 no se reprodujo la infracción.

| Estado | Tema | Contraste calculado estáticamente |
|---|---|---:|
| Inactivo | Claro | 13,42:1 |
| Hover o actual | Claro | 11,83:1 |
| Inactivo | Oscuro | 14,97:1 |
| Hover o actual | Oscuro | 9,62:1 |

Son cálculos de pares de tokens, no mediciones dinámicas de todos los estados. Comprobar contraste efectivo y foco manualmente.

## A11Y-004 — Acceso estrecho

En acceso a 320 px el documento medía 372 px en E0 y E1 y 320 px en E2 y E3, en ambos temas. Posible impacto: navegación horizontal y controles difíciles de alcanzar; WCAG 1.4.10 requiere revisión más amplia. Se adaptaron botón de clave de acceso, altura, mínimos de cuadrícula, panel y posición de recuperación, sin ocultar el desbordamiento global. Faltan zoom 400 %, texto ampliado, errores y otros usos del componente.

## TEST-001 — Instrumento de Aules

`getByLabel('Grupo')` coincidía con una región y un combobox, y ocho pruebas se interrumpían antes de medir. Se cambió exclusivamente a `getByRole('combobox', { name: 'Grupo', exact: true })`. R1 completó las ocho mediciones con diferencia cero; no se cambió grupo ni criterios. Es una reparación del instrumento, no una corrección adicional del producto. Su lista diagnóstica no es aserción independiente y omite ciertos contenedores y elementos con izquierda negativa.
