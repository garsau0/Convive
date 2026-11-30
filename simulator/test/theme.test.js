import { test } from 'node:test';
import assert from 'node:assert/strict';
import { applyTheme, normalizeTheme, readTheme } from '../js/theme.js';

function fakeRoot() {
  const attrs = {};
  return {
    dataset: new Proxy({}, { set: (_, k, v) => ((attrs[`data-${k}`] = v), true), get: (_, k) => attrs[`data-${k}`] }),
    removeAttribute: (name) => delete attrs[name],
    attrs,
  };
}

test('por defecto, el tema del sistema', () => {
  assert.equal(normalizeTheme(undefined), 'system');
  assert.equal(normalizeTheme('alto-contraste'), 'system', 'un valor raro no rompe nada');
  assert.equal(normalizeTheme('dark'), 'dark');
});

test('"Claro" y "Oscuro" fijan data-theme; "Según el sistema" lo quita', () => {
  const root = fakeRoot();
  applyTheme('dark', root);
  assert.equal(root.attrs['data-theme'], 'dark');
  applyTheme('light', root);
  assert.equal(root.attrs['data-theme'], 'light');
  applyTheme('system', root);
  assert.equal('data-theme' in root.attrs, false);
});

test('el tema guardado se lee, y si el almacenamiento falla se usa el del sistema', () => {
  assert.equal(readTheme({ getItem: () => 'light' }), 'light');
  assert.equal(readTheme({ getItem: () => null }), 'system');
  assert.equal(readTheme({ getItem: () => { throw new Error('bloqueado'); } }), 'system');
});
