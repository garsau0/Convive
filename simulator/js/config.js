// Configuración del mando. Aquí está todo lo que se puede cambiar sin tocar la lógica.
// Los textos que ve el alumno son los del diccionario de docs/accesibilidad.md.

/**
 * Los 4 botones del mando, en este orden (no se reordenan nunca).
 *
 * Cada botón se distingue por 4 canales a la vez, nunca solo por uno:
 * color, pictograma, relieve y vibración.
 *
 * Relieve (`tactile`): un símbolo sencillo que se nota con el dedo. No es braille: en un botón
 * pequeño no cabe una palabra en braille legible.
 *   - `dots`: puntos en relieve (`count`). 1, 2 y 3 puntos = de mejor a peor.
 *   - `ring`: un anillo grande (círculo hueco). Forma distinta, para encontrar "ayuda" a ciegas.
 */
export const BUTTONS = [
  {
    id: 'good',
    label: 'Bien',
    kind: 'check-in',
    emotion: 'good',
    color: '#8FD3F2', // mando-good (design.md §8.1): 9,0:1 con el texto oscuro (AAA)
    textColor: '#1F2933',
    colorName: 'Celeste',
    pictogram: 'assets/pictogramas/bien-5397.png',
    pictogramName: 'bien',
    tactile: { shape: 'dots', count: 1, text: '1 punto' },
    vibration: [150],
    vibrationText: '1 pulso corto',
  },
  {
    id: 'okay',
    label: 'Regular',
    kind: 'check-in',
    emotion: 'okay',
    color: '#FFD447', // mando-okay: 10,4:1 con el texto oscuro
    textColor: '#1F2933',
    colorName: 'Amarillo',
    pictogram: 'assets/pictogramas/regular-37183.png',
    pictogramName: 'regular',
    tactile: { shape: 'dots', count: 2, text: '2 puntos' },
    vibration: [150, 120, 150],
    vibrationText: '2 pulsos cortos',
  },
  {
    id: 'bad',
    label: 'Mal',
    kind: 'check-in',
    emotion: 'bad',
    color: '#8A3B00', // mando-bad: 7,8:1 con blanco (naranja oscuro, no rojo)
    textColor: '#FFFFFF',
    colorName: 'Naranja oscuro',
    pictogram: 'assets/pictogramas/mal-5504.png',
    pictogramName: 'mal',
    tactile: { shape: 'dots', count: 3, text: '3 puntos' },
    vibration: [600],
    vibrationText: '1 pulso largo',
  },
  {
    id: 'help',
    label: 'Necesito ayuda',
    kind: 'help',
    color: '#1D4E89', // mando-help: 8,4:1 con blanco
    textColor: '#FFFFFF',
    colorName: 'Azul',
    pictogram: 'assets/pictogramas/ayuda-19524.png',
    pictogramName: 'ayuda',
    tactile: { shape: 'ring', text: '1 anillo grande' },
    vibration: [300, 120, 300, 120, 300],
    vibrationText: '3 pulsos medios',
  },
];

/**
 * Lo que nota el alumno cuando cambia el estado de su petición de ayuda.
 * Son patrones distintos de los de los botones, para no confundirlos.
 */
export const STATUS_VIBRATION = {
  seen: { pattern: [80, 100, 80], text: '2 pulsos muy cortos' },
  on_the_way: { pattern: [150, 100, 300, 100, 600], text: '3 pulsos que van creciendo' },
  resolved: { pattern: [100, 60, 100, 60, 100, 60, 100], text: '4 toques rápidos' },
};

/**
 * Nivel de la petición que manda el botón "Necesito ayuda".
 * El mando solo tiene un botón de ayuda, así que no se puede elegir nivel. `urgent` avisa también
 * a la guardia. DECISIÓN DEL EQUIPO pendiente: si se prefiere `uncomfortable`, se cambia aquí.
 */
export const HELP_LEVEL = 'urgent';

/** `button` es el origen reservado en la API para el botón físico. */
export const HELP_SOURCE = 'button';

/**
 * Anti-saturación de "¿Cómo estoy?" (Bien, Regular, Mal). El alumno siempre recibe "Gracias.", pero
 * no se manda al servidor si:
 *   - repite la MISMA emoción antes de `sameEmotionMs` (si cambia de emoción, sí se manda), o
 *   - ya ha mandado `maxPerWindow` en los últimos `windowMs`.
 * "Necesito ayuda" NO se bloquea nunca: mientras hay una petición abierta no se crea otra, y cuando
 * se cierra se puede volver a pedir. Agrupar avisos repetidos es cosa del servidor.
 */
export const CHECKIN_LIMITS = {
  sameEmotionMs: 2 * 60_000,
  maxPerWindow: 5,
  windowMs: 10 * 60_000,
};

/** Cada cuánto se pregunta el estado de la petición (la API es por sondeo). */
export const POLL_MS = 3000;

/**
 * Momento del día para el check-in (campo `moment`). Provisional: sale de la hora, sin preguntar.
 * Cuando exista el horario real (`GET /schedule`), debería salir de ahí.
 */
export const MOMENT_RULES = {
  arrivalUntil: '09:30',
  afterBreakFrom: '11:30',
  afterBreakUntil: '12:30',
};

/** Base relativa al simulador: pasa por su proxy tanto en la raíz como en una subruta. */
export const DEFAULT_API_BASE = './api/v1';

export const DEVICE_NAME = 'Mando (simulador)';

/**
 * Código de prueba que se enseña en la pantalla de emparejar. Es el del servidor de desarrollo
 * (dev/server.js). El backend de la demo necesita un código reutilizable con este mismo valor.
 */
export const DEMO_PAIRING_CODE = '482913';

/** Hosts en los que se permite cambiar la API con `?api=`. En cualquier otro, se ignora. */
export const LOCAL_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

// ---------- Botón de zona (testigos) ----------
// Botón fijo en una zona del centro: alarma silenciosa y anónima. Contrato: POST /zone-alerts.

/** Zonas de la demo: las mismas que backend/database/seeders/DemoSeeder.php (lo comprueba un test). */
export const ZONES = [
  { code: 'patio-pista', name: 'Patio: pista' },
  { code: 'patio-pista-trasera', name: 'Patio: pista trasera' },
  { code: 'pasillo-1', name: 'Pasillo de 1º' },
  { code: 'banos-planta-baja', name: 'Baños de la planta baja' },
  { code: 'comedor', name: 'Comedor' },
  { code: 'aula-1b', name: 'Aula de 1º B' },
  { code: 'aula-2a', name: 'Aula de 2º A' },
  { code: 'entrada', name: 'Entrada' },
];

/** Zona por defecto: donde pasa el acoso a Lucas en los datos de la demo. */
export const DEFAULT_ZONE = 'patio-pista-trasera';

/** Valor público de prueba que solo acepta la API falsa de Node. */
export const MOCK_ZONE_KEY = 'mock-zone-only';

/** Pulsaciones seguidas en menos de este tiempo cuentan como una (dedos nerviosos, doble toque). */
export const ZONE_DEBOUNCE_MS = 3000;

/** El servidor agrupa en un solo aviso las pulsaciones de una zona separadas menos de esto. */
export const ZONE_ALERT_GROUP_MS = 2 * 60_000;

/** Confirmación discreta bajo el dedo: en la zona no suena nada. */
export const ZONE_CONFIRM_VIBRATION = { pattern: [200], text: '1 pulso suave bajo el dedo' };
