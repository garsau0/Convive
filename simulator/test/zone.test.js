// Botón de zona (testigos): alarma silenciosa y anónima. Contrato: POST /zone-alerts.

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createApi } from '../js/api.js';
import { DEFAULT_ZONE, MOCK_ZONE_KEY, ZONES } from '../js/config.js';
import { zoneAlertDecision, zoneAlertSummary } from '../js/logic.js';

test('un doble toque cuenta como una sola pulsación', () => {
  assert.deepEqual(zoneAlertDecision(null, 1000, 3000), { send: true, reason: 'ok' });
  assert.deepEqual(zoneAlertDecision(1000, 2500, 3000), { send: false, reason: 'debounce' });
  assert.equal(zoneAlertDecision(1000, 4001, 3000).send, true);
});

test('lo que ve el profesorado dice la zona y las veces, nunca quién', () => {
  const alert = { zone: { name: 'Patio: pista trasera' }, presses: 3, last_pressed_at: '2026-11-30T11:14:40+01:00' };
  const text = zoneAlertSummary(alert);
  assert.match(text, /Patio: pista trasera/);
  assert.match(text, /3 veces/);
  assert.match(text, /No se sabe quién/);
  assert.match(zoneAlertSummary({ ...alert, presses: 1 }), /1 vez/);
});

test('el aviso de zona es anónimo: manda la clave de la zona y NUNCA el token de la pulsera', async () => {
  let sent;
  const fetchImpl = async (url, init) => {
    sent = { url, ...init };
    return { status: 201, ok: true, json: async () => ({ data: { id: 1 } }) };
  };
  // Aunque haya un token de pulsera en el navegador, no se manda.
  const api = createApi({ baseUrl: '/api/v1', getToken: () => 'token-de-lucas', fetchImpl });
  await api.createZoneAlert('patio-pista', 'clave');
  assert.equal(sent.url, '/api/v1/zone-alerts');
  assert.equal(sent.headers['X-Zone-Key'], 'clave');
  assert.equal(sent.headers.Authorization, undefined);
  assert.equal(sent.credentials, 'omit');
  assert.equal(sent.redirect, 'error');
  assert.deepEqual(JSON.parse(sent.body), { zone_code: 'patio-pista' });
});

test('las zonas son las mismas que las de los datos de la demo del backend', () => {
  const seeder = readFileSync(new URL('../../backend/database/seeders/DemoSeeder.php', import.meta.url), 'utf8');
  const fromSeeder = [...seeder.matchAll(/\['([a-z0-9-]+)', '([^']+)', ZoneType::/g)].map((m) => ({ code: m[1], name: m[2] }));
  assert.ok(fromSeeder.length > 0, 'no se han encontrado zonas en DemoSeeder.php');
  assert.deepEqual(ZONES, fromSeeder);
  assert.ok(ZONES.some((z) => z.code === DEFAULT_ZONE));
});

test('la API falsa agrupa las pulsaciones de una zona y rechaza una clave mala', async (t) => {
  const port = 5197;
  const server = spawn(process.execPath, ['dev/server.js'], {
    cwd: new URL('..', import.meta.url),
    env: { ...process.env, PORT: String(port), HOST: '127.0.0.1', API_PROXY_TARGET: '' },
    stdio: ['ignore', 'pipe', 'inherit'],
  });
  t.after(() => server.kill());
  await new Promise((resolve) => server.stdout.once('data', resolve));

  for (const path of ['/zona.html', '/mando/zona.html']) {
    const page = await fetch(`http://127.0.0.1:${port}${path}`);
    assert.match(await page.text(), /name="convive-zone-mode" content="mock"/);
  }

  const post = (key, body) =>
    fetch(`http://127.0.0.1:${port}/api/v1/zone-alerts`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Zone-Key': key },
      body: JSON.stringify(body),
    });

  const first = await post(MOCK_ZONE_KEY, { zone_code: 'pasillo-1' });
  assert.equal(first.status, 201);
  assert.equal((await first.json()).data.presses, 1);

  const second = await post(MOCK_ZONE_KEY, { zone_code: 'pasillo-1' });
  assert.equal(second.status, 200, 'la segunda pulsación se agrupa');
  const grouped = (await second.json()).data;
  assert.equal(grouped.presses, 2);
  assert.equal(JSON.stringify(grouped).includes('_lastMs'), false, 'sin campos internos');

  assert.equal((await post('mala', { zone_code: 'pasillo-1' })).status, 401);
  assert.equal((await post(MOCK_ZONE_KEY, { zone_code: 'no-existe' })).status, 404);
  assert.equal((await post(MOCK_ZONE_KEY, {})).status, 422);
});

test('si las respuestas llegan desordenadas, se enseña la más reciente', async () => {
  const { newerZoneAlert } = await import('../js/logic.js');
  const a1 = { id: 2, presses: 1 };
  const a2 = { id: 2, presses: 2 };
  assert.equal(newerZoneAlert(null, a1), a1);
  assert.equal(newerZoneAlert(a2, a1), a2, 'la de 1 pulsación llega tarde: no pisa a la de 2');
  assert.equal(newerZoneAlert(a1, a2), a2);
  assert.equal(newerZoneAlert({ id: 2, presses: 5 }, { id: 3, presses: 1 }).id, 3, 'un aviso nuevo gana');
  assert.equal(newerZoneAlert({ id: 3, presses: 1 }, { id: 2, presses: 5 }).id, 3, 'uno viejo no vuelve');
});
