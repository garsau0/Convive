import { test } from 'node:test';
import assert from 'node:assert/strict';
import { isOpen, momentFor, pairingCodeFromQuery, primaryAdult, resolveApiBase, statusText } from '../js/logic.js';
import { patternToSvg, segments, totalMs, vibrate } from '../js/haptics.js';
import { BUTTONS, STATUS_VIBRATION } from '../js/config.js';

const at = (hhmm) => {
  const [h, m] = hhmm.split(':').map(Number);
  return new Date(2026, 10, 30, h, m);
};

test('el momento del día sale de la hora', () => {
  assert.equal(momentFor(at('08:15')), 'arrival');
  assert.equal(momentFor(at('09:29')), 'arrival');
  assert.equal(momentFor(at('09:30')), 'other');
  assert.equal(momentFor(at('11:30')), 'after_break');
  assert.equal(momentFor(at('12:29')), 'after_break');
  assert.equal(momentFor(at('12:30')), 'other');
});

test('?api= solo se acepta en localhost', () => {
  const search = '?api=http://127.0.0.1:4010/';
  assert.equal(resolveApiBase({ search, hostname: 'localhost' }), 'http://127.0.0.1:4010');
  assert.equal(resolveApiBase({ search, hostname: 'mando.example.org' }), './api/v1');
  assert.equal(resolveApiBase({ search: '?api=javascript:alert(1)', hostname: 'localhost' }), './api/v1');
  assert.equal(resolveApiBase({ search: '', hostname: 'localhost' }), './api/v1');
});

test('el código del enlace tiene que ser de 6 cifras', () => {
  assert.equal(pairingCodeFromQuery('?code=482913'), '482913');
  assert.equal(pairingCodeFromQuery('?code=48291'), null);
  assert.equal(pairingCodeFromQuery('?code=abcdef'), null);
  assert.equal(pairingCodeFromQuery(''), null);
});

test('se avisa a la primera persona de confianza', () => {
  assert.equal(primaryAdult({ trusted_adults: [{ id: 3 }, { id: 5 }] }).id, 3);
  assert.equal(primaryAdult({ trusted_adults: [] }), null);
  assert.equal(primaryAdult(null), null);
});

test('los textos del estado son los del diccionario', () => {
  assert.equal(statusText('sent', 'Ana'), 'Enviado.');
  assert.equal(statusText('seen', 'Ana'), 'Ana lo ha visto.');
  assert.equal(statusText('on_the_way', 'Ana'), 'Ana viene.');
  assert.equal(statusText('resolved', 'Ana'), 'Ya está.');
});

test('una petición está abierta hasta que se resuelve o se cancela', () => {
  assert.equal(isOpen({ status: 'sent' }), true);
  assert.equal(isOpen({ status: 'on_the_way' }), true);
  assert.equal(isOpen({ status: 'resolved' }), false);
  assert.equal(isOpen({ status: 'cancelled' }), false);
  assert.equal(isOpen(null), false);
});

test('los patrones de vibración se dibujan a escala', () => {
  assert.deepEqual(segments([150, 120, 150]), [
    { on: true, ms: 150 },
    { on: false, ms: 120 },
    { on: true, ms: 150 },
  ]);
  assert.equal(totalMs([150, 120, 150]), 420);
  assert.equal(patternToSvg([150, 120, 150]).match(/<rect/g).length, 2);
});

test('la vibración no falla si el navegador no la tiene (portátil, iPhone)', () => {
  assert.equal(vibrate([100], {}), false);
  assert.equal(vibrate([100], undefined), false);
  let called = null;
  assert.equal(vibrate([100], { vibrate: (p) => ((called = p), true) }), true);
  assert.deepEqual(called, [100]);
});

test('los avisos de estado no vibran igual que ningún botón', () => {
  const buttons = new Set(BUTTONS.map((b) => b.vibration.join(',')));
  for (const { pattern } of Object.values(STATUS_VIBRATION)) {
    assert.equal(buttons.has(pattern.join(',')), false);
  }
});

test('los cambios de los controles se aplican encima del perfil del servidor', async () => {
  const { mergeProfile } = await import('../js/logic.js');
  const server = { high_contrast: false, communication_mode: 'pictograms_text', vibration: true, text_scale: 1.3, ask_who: false };
  assert.deepEqual(mergeProfile(server, {}), server);
  const merged = mergeProfile(server, { high_contrast: true, communication_mode: 'text_only', text_scale: 2, ask_who: true });
  assert.equal(merged.text_scale, 2);
  assert.equal(merged.high_contrast, false, 'sin alto contraste (D23)');
  assert.equal(merged.communication_mode, 'pictograms_text', 'los pictogramas no se ocultan');
  assert.equal(merged.ask_who, false, 'ask_who no se cambia desde los controles');
  assert.equal(mergeProfile(server, { text_scale: 9 }).text_scale, 2, 'como mucho 200 %');
  assert.equal(mergeProfile(null, { vibration: false }).vibration, false);
});

test('anti-saturación: no se repite la misma emoción en 2 minutos, pero sí se puede cambiar', async () => {
  const { checkInDecision } = await import('../js/logic.js');
  const limits = { sameEmotionMs: 120_000, maxPerWindow: 5, windowMs: 600_000 };
  const t0 = 1_000_000;
  const history = [{ emotion: 'sad', at: t0 }];
  assert.deepEqual(checkInDecision(history, 'sad', t0 + 30_000, limits), { send: false, reason: 'same-emotion' });
  assert.equal(checkInDecision(history, 'good', t0 + 30_000, limits).send, true, 'cambiar de emoción sí se manda');
  assert.equal(checkInDecision(history, 'sad', t0 + 121_000, limits).send, true, 'pasados 2 minutos, sí');
  assert.equal(checkInDecision([], 'good', t0, limits).send, true);
});

test('anti-saturación: como mucho 5 en 10 minutos', async () => {
  const { checkInDecision } = await import('../js/logic.js');
  const limits = { sameEmotionMs: 120_000, maxPerWindow: 5, windowMs: 600_000 };
  const t0 = 1_000_000;
  const emotions = ['good', 'okay', 'sad', 'good', 'okay'];
  const history = emotions.map((emotion, i) => ({ emotion, at: t0 + i * 1000 }));
  assert.deepEqual(checkInDecision(history, 'sad', t0 + 10_000, limits), { send: false, reason: 'too-many' });
  assert.equal(checkInDecision(history, 'sad', t0 + 601_000, limits).send, true, 'pasada la ventana, sí');
});
