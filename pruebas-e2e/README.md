# Pruebas de interfaz de Convive

Infraestructura independiente de Playwright, TypeScript, Chromium y axe-core para
detectar regresiones de interfaz y accesibilidad. Incluye una matriz de estados
seguros y pruebas representativas de navegación, teclado, foco y adaptación;
no evalúa lógica de negocio ni mecanismos avanzados de autenticación.

La [evidencia E0–E3](../documentacion/evaluacion-de-accesibilidad.md) es histórica. La batería no se ha repetido en `78ed347`; consulta el [alcance pendiente en Incidencias](../documentacion/pruebas.md) y la [reevaluación manual](../documentacion/evaluaciones-manuales-posteriores-a-e3.md).

## Requisitos y preparación

Necesitas Node.js (22.12 o superior según el lock), npm, y Convive y el simulador funcionando con datos
sintéticos. Sigue primero la [instalación local](../INSTALACION.md), que obtiene
Sail antes de usarlo. Históricamente Laravel, PostgreSQL y el simulador
funcionaban en Docker y Playwright se ejecutaba en Arch Linux. Si ya existe la
instalación Sail, la persona usuaria puede iniciar los servicios y compilar desde la raíz:

```bash
cd backend
./vendor/bin/sail up -d
./vendor/bin/sail npm run build
```

El simulador ya forma parte de Sail. La guía del ZIP usa `http://localhost:8000`
para la aplicación y `http://localhost:5174` para el simulador. Ajusta
`CONVIVE_URL` al origen que instalaste.
Para parar sin eliminar datos, desde `backend`: `./vendor/bin/sail stop`.
No se ejecutan migraciones ni seeders desde esta infraestructura.

Desde la raíz del repositorio:

```bash
cd pruebas-e2e
npm ci
npx playwright install chromium
cp .env.example .env
```

Arch Linux no es una distribución oficialmente soportada por Playwright: este
descarga una compilación de reserva. En el entorno probado funcionaron el
Chromium gestionado y `/usr/bin/chromium` en modo headless; esto no garantiza
compatibilidad futura ni equivalencia entre navegadores. Por defecto se usa el
gestionado. Si falla, configura `CHROMIUM_EXECUTABLE_PATH=/usr/bin/chromium`
en `.env`, ajustando la ruta a tu instalación. No se instalan dependencias del
sistema automáticamente; consulta el error de arranque si faltan bibliotecas.
El modo visible requiere además una sesión gráfica funcional.

Edita `.env` en privado:

| Variable | Uso |
|---|---|
| `CONVIVE_URL` | Origen local de la aplicación; por defecto `http://localhost`. |
| `SIMULADOR_URL` | Origen local del simulador; por defecto `http://localhost:5174`. |
| `DOCENTE_EMAIL`, `DOCENTE_PASSWORD` | Cuenta docente sintética existente; necesarias para el panel. |
| `COORDINACION_EMAIL`, `COORDINACION_PASSWORD` | Cuenta sintética existente, preparada para pruebas posteriores. |
| `CHROMIUM_EXECUTABLE_PATH` | Ruta opcional al Chromium del sistema. |

Utiliza las cuentas sintéticas creadas en la [instalación](../INSTALACION.md);
el instrumento no crea cuentas. Si faltan, las pruebas que las requieren pueden
omitirse. Un acceso incorrecto o que requiera
doble factor falla como problema de autenticación, no como infracción axe.
Las variables del entorno tienen prioridad sobre `.env`. Solo se aceptan
orígenes HTTP(S) de `localhost`, `127.0.0.1` o `::1`, sin rutas ni credenciales;
las pruebas actuales bloquean peticiones del navegador a destinos externos.
Esto no acredita que los datos del servidor local sean sintéticos: compruébalo
antes de ejecutar. No apuntes a la demo pública ni a datos reales.

## Ejecución

Desde `pruebas-e2e/`:

```bash
npm run comprobar-tipos
npm run pruebas:infraestructura
npm run pruebas
npm run pruebas:accesibilidad
npm run pruebas:navegacion
npm run pruebas:teclado
npm run pruebas:foco
npm run pruebas:responsive
npm run pruebas:visible
npm run pruebas:ui
npm run informe
```

Los scripts seleccionan la categoría indicada. Para enumerar y seleccionar:

```bash
npx playwright test --list
npx playwright test pruebas/accesibilidad.spec.ts --grep 'acceso.*movil.*oscuro'
```

El comando histórico con capturas responsive es `CAPTURAS_E2E=1 npm run pruebas`.
Consulta los [resultados derivados E0–E3](../recursos/evaluacion/README.md) sin
generar otra ejecución. No se incluyen los informes originales, trazas,
capturas ni sesiones.

La ejecución usa un worker, sin reintentos y Chromium headless. Las pruebas de
axe recorren cada estado del catálogo en 1920 × 1080, 1366 × 768, 390 × 844 y
320 × 800, con tema claro y oscuro. Responsive recorre las pantallas marcadas
como principales en esas ocho combinaciones. Navegación de la web usa escritorio
y móvil; teclado y foco usan combinaciones representativas, no la matriz completa.
Las pruebas iniciales y sintéticas utilizan 1366 × 768. El perfil de cada prueba
figura en su título. Cada caso tiene un contexto aislado.

Se aplica el mecanismo de preferencias de Flux (`flux.appearance`) o del
simulador (`mando.theme`) antes de cargar y se comprueba la clase o atributo
resultante. Esto prueba el estado aplicado, no sustituye una comprobación manual
de todos los colores ni prueba por sí mismo el control de apariencia.

No arranca ni detiene Sail. Si un servicio no responde, las pruebas
correspondientes se omiten, no se consideran superadas. Un servidor que responde
con error produce un fallo. El simulador se evalúa sin emparejar ni enviar datos.

Los informes están en `informes/html/` y `informes/resultados.json`; los
resultados temporales, capturas y trazas de fallos en `resultados/`. Los
adjuntos JSON completos de axe incluyen violaciones, comprobaciones superadas,
incompletas y no aplicables. Las ejecuciones posteriores sustituyen resultados.
Los informes, capturas y trazas pueden contener datos visibles, solicitudes,
credenciales o cookies: están excluidos de Git y deben revisarse antes de
compartirlos. Las sesiones por perfil se reutilizan solo durante una ejecución
para evitar saturar el acceso; se guardan en `sesiones/`, excluido de Git, y
cada ejecución usa un identificador nuevo. Pueden contener cookies: bórralas
manualmente cuando ya no sean necesarias. Una sesión caducada falla de forma
explícita. Para capturas locales
opcionales en las pruebas responsive, usa `CAPTURAS_E2E=1 npm run
pruebas:responsive`; se guardan con pantalla, estado, resolución y tema en
`resultados/`. No se captura la pantalla de perfil de forma opcional. Las
capturas de fallos y trazas también pueden contener datos de cuenta. Utiliza
exclusivamente datos sintéticos y revisa todas las evidencias antes de publicarlas.

## Interpretación

Se usan las etiquetas de reglas disponibles `wcag2a`, `wcag2aa`, `wcag21a`,
`wcag21aa` y `wcag22aa`; axe-core 4.14.1 no incluye reglas `wcag22a`.
No se desactivan reglas de estas etiquetas. Una comprobación incompleta necesita
revisión manual; cero violaciones no equivale a conformidad WCAG. axe no cubre
todos los criterios. Las comprobaciones de Playwright y los resultados de axe
son evidencias diferentes, y deben complementarse con teclado real, lector de
pantalla, revisión visual, zoom y evaluación con personas usuarias.

320 px CSS no equivale a verificar zoom del navegador al 400 %. Ausencia de
desbordamiento global no demuestra por sí sola reflow; tablas y mapas pueden
necesitar desplazamiento localizado. El detector adjunta medidas y candidatos,
con tolerancia de un píxel, sin excluir el desbordamiento global por la presencia
de tablas. La revisión de foco automático no acredita contraste ni apariencia
del indicador. La experiencia real con NVDA, otros lectores y su cursor virtual
no se reproduce mediante pulsaciones de Playwright.

El catálogo incluye histórico, filtros, búsquedas, cinco pestañas, revisión manual
de incidencia, formulario público vacío y controles del simulador de zona. No
envía incidencias ni comunicaciones válidas, no modifica avisos ni empareja.
Los estados dependientes de registros, permisos o datos ausentes se omiten o
fallan explícitamente según corresponda; no se generan datos para conseguirlos.
No se comprueban cambios de estado persistente, resolución real de avisos,
diálogos de seguridad, captura de voz ni IA. Algunos recorridos y filtros solo se
prueban en un tamaño o perfil: consulta los títulos de `--list`.
