// Simulador del botón de zona: alarma silenciosa y anónima para testigos.
// Demostración: /mando/zone-alerts en Laravel o la API falsa de Node.

import {
  DEFAULT_ZONE,
  MOCK_ZONE_KEY,
  ZONE_CONFIRM_VIBRATION,
  ZONE_DEBOUNCE_MS,
  ZONES,
} from './config.js';
import { ApiError, NetworkError, createApi } from './api.js';
import { patternToSvg, vibrate } from './haptics.js';
import { newerZoneAlert, resolveApiBase, zoneAlertDecision, zoneAlertSummary } from './logic.js';
import { tactileToSvg } from './tactile.js';
import { bindThemeControl } from './theme.js';

const $ = (id) => document.getElementById(id);

const mock = document.querySelector('meta[name="convive-zone-mode"]').content === 'mock';
const state = { offline: false, zone: null, sending: false, lastAlert: null };
const lastSentByZone = new Map();

const apiBase = mock ? resolveApiBase({ search: location.search, hostname: location.hostname }) : '/mando';
const api = createApi({ baseUrl: apiBase, getToken: () => null, isOffline: () => state.offline });

function zoneFromUrl(zones) {
  const code = new URLSearchParams(location.search).get('zone');
  return zones.find((z) => z.code === code) ?? zones.find((z) => z.code === DEFAULT_ZONE) ?? zones[0];
}

function say(text) {
  const status = $('zone-status');
  status.textContent = '';
  clearTimeout(say.timer);
  say.timer = setTimeout(() => {
    status.textContent = text;
  }, 50);
}

function setLight(on) {
  $('zone-light').classList.toggle('is-on', on);
}

function showAvailability() {
  const unavailable = state.sending || !state.zone;
  $('zone-button').setAttribute('aria-disabled', String(unavailable));
  $('zone-select').disabled = unavailable;
  $('zone-offline').disabled = unavailable;
}

function announceAvailability() {
  say(state.offline ? 'No funciona. Busca a un profe.' : 'Puedes avisar.');
}

function setZone(zone, { updateUrl = true } = {}) {
  state.zone = zone;
  state.lastAlert = null;
  $('zone-title').textContent = zone.name;
  document.title = `${zone.name} · Botón de zona`;
  $('zone-select').value = zone.code;
  $('teacher-view').textContent = 'Este botón aún no ha enviado avisos.';
  $('zone-sent').textContent = 'Sin pulsar todavía.';
  setLight(false);
  announceAvailability();
  showAvailability();
  if (updateUrl) {
    const params = new URLSearchParams(location.search);
    params.set('zone', zone.code);
    history.replaceState(null, '', `${location.pathname}?${params}`);
  }
}

async function onPress() {
  // Una pulsación durante el envío no altera el estado ni produce otro anuncio.
  const zone = state.zone;
  if (state.sending || !zone) return;
  const decision = zoneAlertDecision(lastSentByZone.get(zone.code), Date.now(), ZONE_DEBOUNCE_MS);
  if (!decision.send) {
    // Doble toque: ya se ha mandado, sin otro envío ni anuncio.
    $('zone-sent').textContent = 'No se ha mandado otra vez: era la misma pulsación (doble toque).';
    return;
  }

  state.sending = true;
  showAvailability();
  setLight(false);
  $('zone-sent').textContent = 'Enviando aviso…';
  say('Enviando aviso…');

  try {
    const result = await (mock ? api.createZoneAlert(zone.code, MOCK_ZONE_KEY) : api.createDemoZoneAlert(zone.code));
    if (!result || !Number.isInteger(result.id) || result.zone?.code !== zone.code
      || typeof result.zone.name !== 'string'
      || !Number.isInteger(result.presses) || result.presses < 1
      || typeof result.last_pressed_at !== 'string' || Number.isNaN(Date.parse(result.last_pressed_at))) {
      throw new Error('Respuesta inesperada');
    }
    state.lastAlert = newerZoneAlert(state.lastAlert, result);
    lastSentByZone.set(zone.code, Date.now());
    setLight(true);
    vibrate(ZONE_CONFIRM_VIBRATION.pattern);
    say(mock ? 'Aviso simulado.' : 'Aviso enviado.');
    $('teacher-view').textContent = zoneAlertSummary(state.lastAlert);
    $('zone-sent').textContent = result.presses === 1
      ? `Aviso ${mock ? 'simulado' : 'recibido'} n.º ${result.id}.`
      : `Aviso ${mock ? 'simulado' : 'recibido'} n.º ${result.id}: ${result.presses} pulsaciones agrupadas.`;
  } catch (error) {
    const status = error instanceof ApiError ? error.status : null;
    if (status !== null && status >= 400 && status < 500) {
      $('zone-sent').textContent = status === 429
        ? 'Aviso no enviado: demasiadas pulsaciones.'
        : 'El servidor ha rechazado el aviso.';
      say('No funciona. Busca a un profe.');
    } else if (state.offline) {
      $('zone-sent').textContent = 'Aviso no enviado: sin conexión simulada.';
      say('No funciona. Busca a un profe.');
    } else {
      $('zone-sent').textContent = error instanceof NetworkError
        ? 'Error de conexión: recepción sin confirmar.'
        : 'El servidor no ha confirmado la recepción.';
      say('No sabemos si llegó. Busca a un profe.');
    }
  } finally {
    state.sending = false;
    showAvailability();
  }
}

async function init() {
  $('zone-offline').addEventListener('change', (e) => {
    state.offline = e.target.checked;
    setLight(false);
    announceAvailability();
  });
  $('zone-button').addEventListener('click', onPress);
  $('zone-tactile').innerHTML = tactileToSvg({ shape: 'ring' }, { height: 32 });
  $('zone-vibration').innerHTML = patternToSvg(ZONE_CONFIRM_VIBRATION.pattern, { width: 60 });
  $('zone-vibration-text').textContent = ZONE_CONFIRM_VIBRATION.text;
  $('zone-api-base').textContent = apiBase;
  bindThemeControl([...document.querySelectorAll('input[name="theme"]')], window.localStorage);

  if (mock) {
    $('zone-connection').textContent = 'Simulación independiente. No avisa al profesorado.';
    $('teacher-title').textContent = 'Último aviso simulado';
  } else {
    say('Cargando zonas…');
  }

  let zones;
  try {
    zones = mock ? ZONES : await api.listDemoZones();
    if (!Array.isArray(zones) || !zones.length || zones.some((zone) =>
      typeof zone?.code !== 'string' || typeof zone.name !== 'string')) {
      throw new Error('No hay zonas disponibles');
    }
  } catch {
    $('zone-connection').textContent = 'No se han podido cargar las zonas.';
    say('No funciona. Busca a un profe.');
    return;
  }

  const select = $('zone-select');
  for (const zone of zones) select.add(new Option(zone.name, zone.code));
  select.addEventListener('change', () => setZone(zones.find((z) => z.code === select.value)));
  if (!mock) $('zone-connection').textContent = 'Los avisos se envían a Convive.';
  setZone(zoneFromUrl(zones), { updateUrl: false });
}

init();
