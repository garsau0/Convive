// Lógica sin pantalla: se puede probar con `node --test`.

import { DEFAULT_API_BASE, LOCAL_HOSTS, MOMENT_RULES } from './config.js';

function minutes(hhmm) {
  const [h, m] = hhmm.split(':').map(Number);
  return h * 60 + m;
}

/** Momento del día para el check-in: `arrival`, `after_break` u `other`. */
export function momentFor(date = new Date(), rules = MOMENT_RULES) {
  const now = date.getHours() * 60 + date.getMinutes();
  if (now < minutes(rules.arrivalUntil)) return 'arrival';
  if (now >= minutes(rules.afterBreakFrom) && now < minutes(rules.afterBreakUntil)) return 'after_break';
  return 'other';
}

/**
 * Qué API usar: `?api=` (solo en local) o, si no, la de por defecto (la misma web).
 *
 * `?api=` solo se acepta si la página está en localhost: si no, un enlace malicioso podría hacer
 * que el código de emparejamiento de un alumno se mandara a otro servidor.
 */
export function resolveApiBase({ search = '', hostname = '' } = {}) {
  const fromQuery = new URLSearchParams(search).get('api');
  if (fromQuery && LOCAL_HOSTS.includes(hostname) && /^https?:\/\//.test(fromQuery)) {
    return fromQuery.replace(/\/+$/, '');
  }
  return DEFAULT_API_BASE;
}

/** Código de emparejamiento del enlace (`?code=482913`), o null si no es de 6 cifras. */
export function pairingCodeFromQuery(search = '') {
  const code = new URLSearchParams(search).get('code');
  return code && /^[0-9]{6}$/.test(code) ? code : null;
}

/** Persona a la que se avisa: la primera de confianza, o null ("a cualquier profe"). */
export function primaryAdult(student) {
  return student?.trusted_adults?.[0] ?? null;
}

/** Texto del estado de la petición, con las palabras del diccionario. */
export function statusText(status, adultName) {
  const name = adultName || 'Una persona adulta';
  switch (status) {
    case 'sent':
      return 'Enviado.';
    case 'seen':
      return `${name} lo ha visto.`;
    case 'on_the_way':
      return `${name} viene.`;
    case 'resolved':
      return 'Ya está.';
    default:
      return '';
  }
}

/** Una petición está abierta mientras no esté resuelta ni cancelada. */
export function isOpen(helpRequest) {
  return Boolean(helpRequest) && ['sent', 'seen', 'on_the_way'].includes(helpRequest.status);
}

/**
 * Perfil que se aplica: el del servidor con los cambios hechos en los controles del simulador
 * encima. Solo se aceptan los campos que se pueden probar desde los controles.
 */
export function mergeProfile(serverProfile, overrides) {
  // Sin alto contraste (D23) ni "solo texto" (la pulsera lleva el pictograma impreso).
  const allowed = ['vibration', 'text_scale'];
  const clean = Object.fromEntries(
    Object.entries(overrides ?? {}).filter(([key, value]) => allowed.includes(key) && value !== undefined),
  );
  const merged = { ...(serverProfile ?? {}), ...clean };
  if (merged.text_scale !== undefined) {
    merged.text_scale = Math.min(2, Math.max(1, Number(merged.text_scale) || 1));
  }
  return merged;
}

/**
 * ¿Se manda este "¿Cómo estoy?" al servidor? `history`: los ya mandados, [{ emotion, at }] con `at`
 * en milisegundos. Devuelve { send, reason } con reason 'ok', 'same-emotion' o 'too-many'.
 */
export function checkInDecision(history, emotion, now, limits) {
  const recent = (history ?? []).filter((h) => now - h.at < limits.windowMs);
  const last = recent.at(-1);
  if (last && last.emotion === emotion && now - last.at < limits.sameEmotionMs) {
    return { send: false, reason: 'same-emotion' };
  }
  if (recent.length >= limits.maxPerWindow) return { send: false, reason: 'too-many' };
  return { send: true, reason: 'ok' };
}

/**
 * Botón de zona: ¿se manda esta pulsación? Las que llegan muy seguidas (doble toque) cuentan como
 * una. Agrupar pulsaciones durante minutos lo hace el servidor, que así sabe cuántas veces se pulsó.
 */
export function zoneAlertDecision(lastSentAt, now, debounceMs) {
  if (lastSentAt && now - lastSentAt < debounceMs) return { send: false, reason: 'debounce' };
  return { send: true, reason: 'ok' };
}

/** Texto para el profesorado: lo que verían en el panel. */
export function zoneAlertSummary(alert) {
  const time = new Date(alert.last_pressed_at).toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
  const times = alert.presses === 1 ? '1 vez' : `${alert.presses} veces`;
  return `Aviso de testigo en ${alert.zone.name}. Pulsado ${times}, la última a las ${time}. No se sabe quién lo ha pulsado.`;
}

/**
 * Botón de zona: de dos respuestas del servidor, la que hay que enseñar. Pueden llegar desordenadas
 * (una petición lenta contesta después de otra más rápida): manda el aviso más nuevo y, dentro del
 * mismo aviso, el que lleva más pulsaciones.
 */
export function newerZoneAlert(current, incoming) {
  if (!current) return incoming;
  if (incoming.id !== current.id) return incoming.id > current.id ? incoming : current;
  return incoming.presses >= current.presses ? incoming : current;
}
