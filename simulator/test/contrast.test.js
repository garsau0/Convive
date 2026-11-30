// Contraste de los botones del mando: objetivo WCAG 2.2 AAA (docs/design.md §2 y §8.1).
// La CI comprueba los tokens con scripts/check_contrast.py; este test comprueba que el simulador
// usa esos mismos colores.

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { BUTTONS } from '../js/config.js';

const BG = '#F6F4EF';
const EDGE = '#1F2933'; // mando-edge

function luminance(hex) {
  const [r, g, b] = [1, 3, 5]
    .map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
    .map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contrast(a, b) {
  const [high, low] = [luminance(a), luminance(b)].sort((x, y) => y - x);
  return (high + 0.05) / (low + 0.05);
}

test('el texto de cada botón llega a 7:1 (AAA)', () => {
  for (const b of BUTTONS) {
    const ratio = contrast(b.textColor, b.color);
    assert.ok(ratio >= 7, `${b.label}: ${ratio.toFixed(2)}:1`);
  }
});

test('la forma de cada botón se ve: borde oscuro a 3:1 con el fondo y con el botón', () => {
  assert.ok(contrast(EDGE, BG) >= 3);
  for (const b of BUTTONS) {
    const ratio = Math.max(contrast(b.color, BG), contrast(EDGE, b.color));
    assert.ok(ratio >= 3, `${b.label}: ${ratio.toFixed(2)}:1`);
  }
});

test('los colores del simulador son los tokens del mando de design.md', () => {
  const design = readFileSync(new URL('../../docs/design.md', import.meta.url), 'utf8');
  const tokens = Object.fromEntries(
    [...design.matchAll(/^\|\s*`(mando-[a-z]+)`\s*\|\s*`(#[0-9A-Fa-f]{6})`/gm)].map((m) => [m[1], m[2].toUpperCase()]),
  );
  const expected = { good: 'mando-good', okay: 'mando-okay', bad: 'mando-bad', help: 'mando-help' };
  for (const b of BUTTONS) {
    assert.equal(b.color.toUpperCase(), tokens[expected[b.id]], `${b.label} no coincide con ${expected[b.id]}`);
  }
  assert.equal(tokens['mando-edge'], EDGE);
});
