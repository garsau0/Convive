import { test } from 'node:test';
import assert from 'node:assert/strict';
import { tactileKey, tactileToSvg } from '../js/tactile.js';
import { BUTTONS } from '../js/config.js';

test('los puntos se dibujan uno por uno', () => {
  assert.equal(tactileToSvg({ shape: 'dots', count: 1 }).match(/<circle/g).length, 1);
  assert.equal(tactileToSvg({ shape: 'dots', count: 3 }).match(/<circle/g).length, 3);
});

test('el anillo es un círculo hueco', () => {
  const svg = tactileToSvg({ shape: 'ring' });
  assert.match(svg, /fill="none"/);
  assert.equal(svg.match(/<circle/g).length, 1);
});

test('el relieve es decorativo para el lector de pantalla', () => {
  for (const b of BUTTONS) assert.match(tactileToSvg(b.tactile), /aria-hidden="true"/);
});

test('un relieve que no existe da error, no un hueco', () => {
  assert.throws(() => tactileToSvg({ shape: 'estrella' }), /desconocido/);
  assert.throws(() => tactileToSvg({ shape: 'dots', count: 7 }), /no válido/);
});

test('cada botón tiene color, pictograma, relieve y vibración distintos', () => {
  const distinct = (values, what) => assert.equal(new Set(values).size, BUTTONS.length, `${what} repetido`);
  distinct(BUTTONS.map((b) => b.color), 'color');
  distinct(BUTTONS.map((b) => b.pictogram), 'pictograma');
  distinct(BUTTONS.map((b) => tactileKey(b.tactile)), 'relieve');
  distinct(BUTTONS.map((b) => b.vibration.join(',')), 'vibración');
});

test('"Necesito ayuda" tiene una forma distinta de todos los demás', () => {
  const help = BUTTONS.find((b) => b.id === 'help');
  const others = BUTTONS.filter((b) => b.id !== 'help');
  assert.ok(others.every((b) => b.tactile.shape !== help.tactile.shape));
});
