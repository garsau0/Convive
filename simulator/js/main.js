// Simulador del mando: une la pantalla, la API y la respuesta del mando (color, pictograma,
// relieve y vibración).

import {
  BUTTONS,
  CHECKIN_LIMITS,
  DEMO_PAIRING_CODE,
  DEVICE_NAME,
  HELP_LEVEL,
  HELP_SOURCE,
  POLL_MS,
  STATUS_VIBRATION,
} from './config.js';
import { ApiError, NetworkError, createApi } from './api.js';
import { tactileToSvg } from './tactile.js';
import { bindThemeControl, readTheme } from './theme.js';
import { patternToSvg, totalMs, vibrate } from './haptics.js';
import {
  checkInDecision,
  isOpen,
  mergeProfile,
  momentFor,
  pairingCodeFromQuery,
  primaryAdult,
  resolveApiBase,
  statusText,
} from './logic.js';
import { createQueue } from './queue.js';

const TOKEN_KEY = 'mando.token';
const STUDENT_KEY = 'mando.student';
const PROFILE_KEY = 'mando.profile'; // cambios hechos en los controles del simulador
const CHECKIN_HISTORY_KEY = 'mando.checkin-history'; // para la anti-saturación

const $ = (id) => document.getElementById(id);
const storage = window.localStorage;

const state = {
  student: null,
  help: null,
  pollTimer: null,
  outside: false,
  vibrationOn: true,
  checkInSending: false,
  helpSending: false,
};

const apiBase = resolveApiBase({ search: location.search, hostname: location.hostname });
const api = createApi({
  baseUrl: apiBase,
  getToken: () => storage.getItem(TOKEN_KEY),
  isOffline: () => state.outside,
});
const queue = createQueue(storage);

// ---------- Vistas ----------

const APP_NAME = 'Pulsera';
let firstScreen = true;

/**
 * En una transición real, actualiza el título y orienta al título de la nueva pantalla.
 */
function show(viewId, { focus = true } = {}) {
  const alreadyVisible = !$(viewId).hidden && !firstScreen;
  for (const view of document.querySelectorAll('.view')) view.hidden = view.id !== viewId;
  const heading = $(viewId).querySelector('h1');
  const name = heading?.textContent.trim();
  document.title = name ? `${name} · ${APP_NAME}` : APP_NAME;

  // Primera pantalla (al cargar la página): ni aviso ni foco. El lector empieza por arriba y lee
  // primero el recuadro "Simulación…" (revisión de Eric: el foco en el h1 se lo saltaba).
  // En los cambios posteriores se enfoca el título, sin anunciarlo además en otra región.
  const isFirst = firstScreen;
  firstScreen = false;
  if (isFirst || alreadyVisible) return;
  if (focus) heading?.focus();
}

/**
 * Escribe en la región que anuncia el lector de pantalla.
 * `inCard`: el texto ya se ve en la tarjeta de la petición, así que en pantalla no se repite.
 */
function say(text, { inCard = false } = {}) {
  // Se vacía y se vuelve a escribir para que el lector lo anuncie aunque el texto se repita.
  const status = $('status');
  status.classList.toggle('is-in-card', inCard);
  status.textContent = '';
  clearTimeout(say.timer);
  say.timer = setTimeout(() => {
    status.textContent = text;
  }, 50);
}

function adultName() {
  return primaryAdult(state.student)?.name ?? 'una persona adulta';
}

function offlineText() {
  return `No hay internet. Busca a ${adultName()}.`;
}

function setConnection(online) {
  $('connection').textContent = online
    ? 'Mando conectado al wifi del centro.'
    : 'Mando sin conexión con el centro.';
}

// ---------- Emparejar ----------

function showPair(errorText = '', { invalid = false } = {}) {
  stopPolling();
  show('view-pair');
  $('pair-code').setAttribute('aria-invalid', invalid ? 'true' : 'false');
  $('pair-error').textContent = errorText;
}

async function pair(code) {
  cancelAnimationFrame(pair.errorFrame);
  $('pair-error').textContent = '';
  $('pair-code').setAttribute('aria-invalid', 'false');
  try {
    const result = await api.pair(code, DEVICE_NAME);
    storage.setItem(TOKEN_KEY, result.token);
    removeCodeFromUrl();
    await loadDevice(result.student);
  } catch (error) {
    removeCodeFromUrl();
    showPair(pairErrorText(error), { invalid: error instanceof ApiError && error.status === 422 });
  }
}

function pairErrorText(error) {
  if (error instanceof NetworkError) return 'No hay conexión con el servidor. Prueba otra vez.';
  if (error instanceof ApiError && error.status === 422) return 'El código no vale o ha caducado. Pide otro.';
  if (error instanceof ApiError && error.status === 429) return 'Demasiados intentos. Espera 1 minuto.';
  return 'No se ha podido emparejar. Prueba otra vez.';
}

function removeCodeFromUrl() {
  const params = new URLSearchParams(location.search);
  if (!params.has('code')) return;
  params.delete('code');
  const query = params.toString();
  history.replaceState(null, '', `${location.pathname}${query ? `?${query}` : ''}`);
}

function unpairLocally() {
  storage.removeItem(TOKEN_KEY);
  storage.removeItem(STUDENT_KEY);
  state.student = null;
  state.help = null;
}

/** 401: el token ya no vale. Se vuelve a emparejar. */
function handleAuth(error) {
  if (error instanceof ApiError && error.status === 401) {
    unpairLocally();
    showPair('El mando ya no está emparejado. Escribe un código nuevo.');
    return true;
  }
  return false;
}

// ---------- Mando ----------

async function loadDevice(studentFromPairing = null) {
  try {
    state.student = studentFromPairing ?? (await api.me());
    storage.setItem(STUDENT_KEY, JSON.stringify(state.student));
    setConnection(true);
  } catch (error) {
    if (handleAuth(error)) return;
    // Sin conexión: se usa lo último que sabíamos del alumno.
    state.student = JSON.parse(storage.getItem(STUDENT_KEY) ?? 'null');
    setConnection(false);
    renderDevice();
    say(offlineText());
    return;
  }

  renderDevice();

  try {
    const active = await api.activeHelpRequest();
    if (isOpen(active)) updateHelp(active, { silent: true });
  } catch (error) {
    handleAuth(error);
  }
  flushQueue();
}

function renderDevice() {
  const student = state.student;
  $('device-title').textContent = student?.display_name ? `Hola, ${student.display_name}` : 'Hola';
  applyCurrentProfile();

  const container = $('device-buttons');
  container.replaceChildren(...BUTTONS.map(buildButton));
  $('api-base').textContent = apiBase;
  updateQueueInfo();
  show('view-device');
}

function buildButton(config) {
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'mando-btn';
  button.dataset.id = config.id;
  button.style.setProperty('--btn-bg', config.color);
  button.style.setProperty('--btn-fg', config.textColor);
  button.innerHTML = `
    <span class="pict"><img src="${config.pictogram}" alt="" width="64" height="64"></span>
    <span class="btn-text">
      <span class="btn-label"></span>
      <span class="tactile" aria-hidden="true">${tactileToSvg(config.tactile)}</span>
    </span>`;
  button.querySelector('.btn-label').textContent = config.label;
  if (config.kind === 'help') {
    // Pista tras "Mal". Solo visual: el lector ya oye "Gracias. Si quieres ayuda, pulsa…" y el foco no
    // se mueve aquí a propósito (un segundo Enter sobre "Mal" mandaría ayuda urgente sin querer).
    const tag = document.createElement('span');
    tag.className = 'suggest-tag';
    tag.setAttribute('aria-hidden', 'true');
    tag.textContent = 'Si quieres ayuda';
    button.append(tag);
  }
  button.addEventListener('click', () => onPress(config));
  return button;
}

// ---------- Perfil de accesibilidad ----------

function readOverrides() {
  try {
    return JSON.parse(storage.getItem(PROFILE_KEY) ?? '{}') ?? {};
  } catch {
    return {};
  }
}

function setOverride(key, value) {
  storage.setItem(PROFILE_KEY, JSON.stringify({ ...readOverrides(), [key]: value }));
  applyCurrentProfile();
}

/** Perfil del servidor + lo cambiado en los controles. Actualiza también los controles. */
function applyCurrentProfile() {
  const profile = mergeProfile(state.student?.accessibility_profile, readOverrides());
  applyProfile(profile);
  $('pf-vibration').checked = profile.vibration !== false;
  for (const radio of document.querySelectorAll('input[name="pf-scale"]')) {
    radio.checked = Number(radio.value) === Number(profile.text_scale ?? 1);
  }
}

function bindProfileControls() {
  const setTheme = bindThemeControl([...document.querySelectorAll('input[name="theme"]')], storage);
  $('pf-vibration').addEventListener('change', (e) => setOverride('vibration', e.target.checked));
  for (const radio of document.querySelectorAll('input[name="pf-scale"]')) {
    radio.addEventListener('change', (e) => setOverride('text_scale', Number(e.target.value)));
  }
  // Dice qué ha hecho: si no había nada cambiado, no se notaba nada y parecía que no funcionaba.
  $('pf-reset').addEventListener('click', () => {
    const hadChanges = Object.keys(readOverrides()).length > 0 || readTheme(storage) !== 'system';
    storage.removeItem(PROFILE_KEY);
    setTheme('system');
    applyCurrentProfile();
    $('pf-reset-status').textContent = '';
    setTimeout(() => {
      $('pf-reset-status').textContent = hadChanges
        ? 'Hecho: vuelve a usarse el perfil del servidor (tema según el sistema).'
        : 'No había nada cambiado: ya se usa el perfil del servidor.';
    }, 50);
  });
}

function applyProfile(profile) {
  const root = document.documentElement;
  const scale = Math.min(2, Math.max(1, Number(profile?.text_scale) || 1));
  root.style.setProperty('--scale', String(scale));
  // Sin alto contraste (D23) ni "solo texto": la pulsera lleva el pictograma impreso y los colores del
  // sistema (modo oscuro, forced-colors) no se bloquean.
  state.vibrationOn = profile?.vibration !== false;
}

async function onPress(config) {
  if (config.kind !== 'help' && state.checkInSending) return;
  if (config.kind === 'help' && state.helpSending) return;
  // vibrate() devuelve false si el navegador no la tiene o la bloquea.
  const vibrated = state.vibrationOn ? vibrate(config.vibration) : null;
  showFeedback(config, vibrated);
  setSuggested(false);
  // La tarjeta de una petición ya terminada ("Ya está.") se quita al pulsar otro botón, no sola.
  if (state.help && !isOpen(state.help)) $('help-card').hidden = true;

  if (config.kind === 'help') {
    await askForHelp();
  } else {
    await checkIn(config);
  }
}

function readHistory() {
  try {
    const items = JSON.parse(storage.getItem(CHECKIN_HISTORY_KEY) ?? '[]');
    return Array.isArray(items) ? items : [];
  } catch {
    return [];
  }
}

function remember(emotion, at) {
  const recent = readHistory().filter((h) => at - h.at < CHECKIN_LIMITS.windowMs);
  storage.setItem(CHECKIN_HISTORY_KEY, JSON.stringify([...recent, { emotion, at }]));
}

const NOT_SENT = {
  'same-emotion': 'No se ha mandado otra vez: es la misma emoción que hace menos de 2 minutos.',
  'too-many': 'No se ha mandado: como mucho 5 "¿Cómo estoy?" cada 10 minutos.',
};

async function checkIn(config) {
  const now = Date.now();
  const decision = checkInDecision(readHistory(), config.emotion, now, CHECKIN_LIMITS);
  if (!decision.send) {
    $('fb-sent').textContent = NOT_SENT[decision.reason];
    say('No se ha enviado otra vez.');
    return;
  }

  const payload = { emotion: config.emotion, moment: momentFor(new Date(now)), zone_code: null };
  const offline = state.outside;
  state.checkInSending = true;
  const buttons = document.querySelectorAll('.mando-btn:not([data-id="help"])');
  for (const button of buttons) button.setAttribute('aria-disabled', 'true');
  $('fb-sent').textContent = 'Enviando…';
  say('Enviando…');
  try {
    const result = await api.createCheckIn(payload);
    if (!result || !Number.isInteger(result.id) || typeof result.created_at !== 'string') {
      $('fb-sent').textContent = 'No sabemos si se ha guardado. Busca a una persona adulta.';
      say('No sabemos si se ha guardado. Busca a una persona adulta.');
      return;
    }
    remember(config.emotion, now);
    setConnection(true);
    $('fb-sent').textContent = 'Mandado al servidor.';
    thankFor(config);
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      say('');
      handleAuth(error);
      return;
    }
    if (error instanceof NetworkError && offline) {
      // No se inició ninguna petición: se puede guardar sin riesgo de duplicarla.
      queue.push(payload);
      remember(config.emotion, now);
      updateQueueInfo();
      setConnection(false);
      $('fb-sent').textContent = 'Sin conexión: guardado para mandarlo al volver al centro.';
      say('Sin conexión. Guardado para enviar después.');
    } else if (error instanceof ApiError && error.status >= 400 && error.status < 500) {
      $('fb-sent').textContent = 'No se ha enviado. Inténtalo otra vez.';
      say('No se ha enviado. Inténtalo otra vez.');
    } else {
      if (error instanceof NetworkError) setConnection(false);
      const message = error instanceof NetworkError
        ? 'Sin conexión. No sabemos si se guardó. Busca a una persona adulta.'
        : 'No sabemos si se ha guardado. Busca a una persona adulta.';
      $('fb-sent').textContent = message;
      say(message);
    }
  } finally {
    state.checkInSending = false;
    for (const button of buttons) button.removeAttribute('aria-disabled');
  }
}

function thankFor(config) {
  const negative = config.id === 'bad';
  if (negative && !isOpen(state.help)) {
    // No es una pregunta de Sí/No: el foco sigue en "Mal" (diccionario de accesibilidad.md).
    say('Gracias. Si quieres ayuda, pulsa «Necesito ayuda».');
    setSuggested(true);
  } else {
    say('Gracias.');
  }
}

async function askForHelp() {
  // Ya hay una petición abierta: no se crea otra (no se satura al profesorado). Se le recuerda al
  // alumno cómo va, con su texto y su vibración.
  if (isOpen(state.help)) {
    $('fb-sent').textContent = 'No se ha mandado otro aviso: ya hay una petición abierta.';
    const adult = state.help.responder ?? state.help.target_adult ?? primaryAdult(state.student);
    say(statusText(state.help.status, adult?.name), { inCard: true });
    const vib = STATUS_VIBRATION[state.help.status];
    // Después de la vibración del botón (que no se corte), la del estado actual.
    const helpButton = BUTTONS.find((b) => b.kind === 'help');
    if (vib && state.vibrationOn) setTimeout(() => vibrate(vib.pattern), totalMs(helpButton.vibration) + 300);
    return;
  }

  const adult = primaryAdult(state.student);
  const offline = state.outside;
  state.helpSending = true;
  $('fb-sent').textContent = 'Enviando…';
  say('Enviando…');
  try {
    const helpRequest = await api.createHelpRequest({
      level: HELP_LEVEL,
      zone_code: null,
      target_adult_id: adult?.id ?? null,
      source: HELP_SOURCE,
    });
    if (!helpRequest || !Number.isInteger(helpRequest.id)
      || !['uncomfortable', 'scared', 'urgent'].includes(helpRequest.level)
      || !['sent', 'seen', 'on_the_way', 'resolved', 'cancelled'].includes(helpRequest.status)
      || typeof helpRequest.created_at !== 'string') {
      const message = 'No sabemos si se ha guardado. Busca a una persona adulta.';
      $('fb-sent').textContent = message;
      say(message);
      return;
    }
    setConnection(true);
    $('fb-sent').textContent = 'Aviso mandado al servidor.';
    updateHelp(helpRequest, { silent: true, announceCancel: true });
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      unpairLocally();
      say('');
      showPair('El mando ya no está emparejado. Escribe un código nuevo. Busca a una persona adulta.');
      return;
    }
    let message;
    if (error instanceof NetworkError && offline) {
      setConnection(false);
      message = offlineText();
      $('fb-sent').textContent = 'Sin conexión: el aviso NO se ha mandado (la ayuda no se guarda para luego).';
    } else if (error instanceof ApiError && error.status >= 400 && error.status < 500) {
      message = 'No se ha enviado. Busca a una persona adulta.';
      $('fb-sent').textContent = message;
    } else {
      if (error instanceof NetworkError) setConnection(false);
      message = error instanceof NetworkError
        ? 'Sin conexión. No sabemos si se guardó. Busca a una persona adulta.'
        : 'No sabemos si se ha guardado. Busca a una persona adulta.';
      $('fb-sent').textContent = message;
    }
    say(message);
  } finally {
    state.helpSending = false;
  }
}

function setSuggested(on) {
  document.querySelector('.mando-btn[data-id="help"]')?.classList.toggle('is-suggested', on);
}

// ---------- Petición de ayuda ----------

/**
 * `announceCancel`: al pedir ayuda, el foco se queda en "Necesito ayuda" (lo prefiere Eric: no
 * cambia nada a quien usa lector). El estado ("Enviado.") se anuncia en #status y, cuando el lector
 * termina, una región educada aparte avisa de que ha aparecido "Ya estoy bien" (se llega con un Tab).
 * Pulsar otra vez "Necesito ayuda" no crea otra petición: solo recuerda cómo va.
 */
function updateHelp(helpRequest, { silent = false, announceCancel = false } = {}) {
  const previous = state.help?.id === helpRequest.id ? state.help.status : null;
  state.help = helpRequest;

  const card = $('help-card');
  const adult = helpRequest.responder ?? helpRequest.target_adult ?? primaryAdult(state.student);
  const done = !isOpen(helpRequest);
  const text = done ? 'Ya está.' : statusText(helpRequest.status, adult?.name);

  $('help-text').textContent = text;
  const img = $('help-adult-img');
  const src = adult?.photo_url || adult?.pictogram_url;
  img.hidden = !src;
  if (src) img.src = src;

  card.classList.toggle('is-done', done);
  // Solo se recupera el foco si el botón que desaparece aún lo tenía.
  const restoreFocus = done && document.activeElement === $('help-cancel');
  $('help-cancel').hidden = done;
  card.hidden = false;
  if (restoreFocus && !$('view-device').hidden && $('help-text').getClientRects().length) {
    $('help-text').focus();
  }
  // Terminada la petición, "Ya estoy bien" ya no está: fuera el aviso.
  if (done) {
    clearTimeout(announceCancelButton.timer);
    $('help-hint').textContent = '';
  }
  // Mientras se puede cancelar, el texto del estado anuncia también el botón "Ya estoy bien".

  if (previous !== helpRequest.status) {
    say(text, { inCard: true });
    if (announceCancel && !done) announceCancelButton();
    const vib = STATUS_VIBRATION[helpRequest.status];
    const note = $('help-vibration');
    if (vib) {
      if (state.vibrationOn && !silent) vibrate(vib.pattern);
      note.innerHTML = `Vibración: ${patternToSvg(vib.pattern, { width: 120, height: 18 })} `;
      note.append(vib.text);
      note.hidden = false;
    } else {
      note.hidden = true;
    }
  }

  if (done) stopPolling();
  else startPolling();
}

/** Aviso educado (aria-live="polite"): espera a que el lector termine de decir el estado. */
function announceCancelButton() {
  const hint = $('help-hint');
  hint.textContent = '';
  clearTimeout(announceCancelButton.timer);
  announceCancelButton.timer = setTimeout(() => {
    hint.textContent = 'Debajo está el botón «Ya estoy bien».';
  }, 1200);
}

function startPolling() {
  if (state.pollTimer) return;
  const tick = async () => {
    if (!isOpen(state.help)) return stopPolling();
    try {
      const fresh = await api.getHelpRequest(state.help.id);
      setConnection(true);
      updateHelp(fresh);
    } catch (error) {
      if (handleAuth(error)) return;
      setConnection(false);
    }
    if (state.pollTimer) state.pollTimer = setTimeout(tick, POLL_MS);
  };
  state.pollTimer = setTimeout(tick, POLL_MS);
}

function stopPolling() {
  clearTimeout(state.pollTimer);
  state.pollTimer = null;
}

async function cancelHelp() {
  if (!isOpen(state.help)) return;
  try {
    const cancelled = await api.cancelHelpRequest(state.help.id);
    updateHelp(cancelled);
  } catch (error) {
    if (handleAuth(error)) return;
    say(offlineText());
  }
}

// ---------- Lo que nota el alumno ----------

function showFeedback(config, vibrated = null) {
  $('feedback-empty').hidden = true;
  $('feedback-list').hidden = false;
  $('fb-label').textContent = config.label;
  $('fb-swatch').style.background = config.color;
  $('fb-color').textContent = config.colorName;
  $('fb-picto').src = config.pictogram;
  $('fb-picto-text').textContent = `«${config.pictogramName}», de ARASAAC`;
  $('fb-tactile').innerHTML = tactileToSvg(config.tactile, { height: 36 });
  $('fb-tactile-text').textContent = config.tactile.text;
  $('fb-vibration').innerHTML = patternToSvg(config.vibration);
  $('fb-vibration-text').textContent = vibrationNote(config.vibrationText, vibrated);
}

/** Texto de la vibración, diciendo por qué no ha vibrado si no lo ha hecho. */
function vibrationNote(text, vibrated) {
  if (!state.vibrationOn) return `${text} (vibración apagada en su perfil)`;
  if (vibrated === false) {
    return `${text} (este navegador no ha dejado vibrar: solo funciona en Android con Chrome; prueba a recargar)`;
  }
  return text;
}

// ---------- Cola sin conexión ----------

async function flushQueue() {
  if (!queue.size()) return;
  try {
    await queue.flush((payload) => api.createCheckIn(payload));
  } catch (error) {
    handleAuth(error);
  }
  updateQueueInfo();
}

function updateQueueInfo() {
  const n = queue.size();
  if (!n) {
    $('queue-info').textContent = 'No hay nada pendiente de mandar.';
    return;
  }
  const what = n === 1 ? '1 "¿Cómo estoy?" guardado' : `${n} "¿Cómo estoy?" guardados`;
  $('queue-info').textContent = `Hay ${what}. Se mandan al volver al centro.`;
}

// ---------- Controles del simulador ----------

async function onOutsideChange(event) {
  state.outside = event.target.checked;
  if (state.outside) {
    setConnection(false);
    say(offlineText());
    return;
  }
  try {
    await api.health();
    setConnection(true);
    say('');
    await flushQueue();
  } catch {
    setConnection(false);
  }
}

async function onUnpair() {
  try {
    await api.unpair();
  } catch {
    // Aunque falle en el servidor, el mando se olvida del token.
  }
  unpairLocally();
  $('help-card').hidden = true;
  showPair();
}

function onPairSubmit(event) {
  event.preventDefault();
  const code = $('pair-code').value.trim();
  if (!/^[0-9]{6}$/.test(code)) {
    $('pair-code').setAttribute('aria-invalid', 'true');
    // Una nueva acción vacía la región antes de volver a insertar el resultado.
    cancelAnimationFrame(pair.errorFrame);
    $('pair-error').textContent = '';
    pair.errorFrame = requestAnimationFrame(() => {
      if ($('view-pair').hidden) return;
      $('pair-error').textContent = 'Escribe 6 cifras.';
    });
    return;
  }
  pair(code);
}

// ---------- Arranque ----------

function init() {
  $('pair-form').addEventListener('submit', onPairSubmit);
  $('help-cancel').addEventListener('click', cancelHelp);
  $('outside').addEventListener('change', onOutsideChange);
  $('unpair').addEventListener('click', onUnpair);
  bindProfileControls();
  applyCurrentProfile();
  $('api-base').textContent = apiBase;
  $('demo-code').textContent = DEMO_PAIRING_CODE;
  // El lector dice también el código, cifra a cifra ("4 8 2 9 1 3"), al llegar al botón.
  $('use-demo-code').setAttribute('aria-label', `Usar el código de prueba: ${[...DEMO_PAIRING_CODE].join(' ')}`);
  $('use-demo-code').addEventListener('click', () => {
    $('pair-code').value = DEMO_PAIRING_CODE;
    pair(DEMO_PAIRING_CODE);
  });

  const code = pairingCodeFromQuery(location.search);
  if (!storage.getItem(TOKEN_KEY)) {
    if (code) pair(code);
    else showPair();
    return;
  }
  removeCodeFromUrl();
  loadDevice();
}

init();
