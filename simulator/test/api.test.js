import { test } from 'node:test';
import assert from 'node:assert/strict';
import { ApiError, NetworkError, createApi } from '../js/api.js';
import { createQueue } from '../js/queue.js';

function fakeFetch(responses) {
  const calls = [];
  const fetchImpl = async (url, init) => {
    calls.push({ url, ...init, body: init.body && JSON.parse(init.body) });
    const next = responses.shift();
    if (next instanceof Error) throw next;
    return {
      status: next.status,
      ok: next.status >= 200 && next.status < 300,
      json: async () => next.body,
    };
  };
  return { fetchImpl, calls };
}

test('manda el token y desenvuelve `data`', async () => {
  const { fetchImpl, calls } = fakeFetch([{ status: 200, body: { data: { display_name: 'Lucas' } } }]);
  const api = createApi({ baseUrl: '/api/v1', getToken: () => 'abc', fetchImpl });
  const me = await api.me();
  assert.equal(me.display_name, 'Lucas');
  assert.equal(calls[0].url, '/api/v1/me');
  assert.equal(calls[0].headers.Authorization, 'Bearer abc');
});

test('la petición de ayuda va con source "button"', async () => {
  const { fetchImpl, calls } = fakeFetch([{ status: 201, body: { data: { id: 1, status: 'sent' } } }]);
  const api = createApi({ baseUrl: '/api/v1', getToken: () => 't', fetchImpl });
  await api.createHelpRequest({ level: 'urgent', zone_code: null, target_adult_id: 3, source: 'button' });
  assert.equal(calls[0].method, 'POST');
  assert.equal(calls[0].url, '/api/v1/help-requests');
  assert.deepEqual(calls[0].body, { level: 'urgent', zone_code: null, target_adult_id: 3, source: 'button' });
});

test('sin red lanza NetworkError; con error del servidor, ApiError con el estado', async () => {
  const { fetchImpl } = fakeFetch([new TypeError('Failed to fetch'), { status: 401, body: { message: 'Unauthenticated.' } }]);
  const api = createApi({ baseUrl: '', getToken: () => null, fetchImpl });
  await assert.rejects(api.health(), NetworkError);
  await assert.rejects(api.me(), (e) => e instanceof ApiError && e.status === 401);
});

test('"fuera del centro" no llega a llamar al servidor', async () => {
  const { fetchImpl, calls } = fakeFetch([]);
  const api = createApi({ baseUrl: '', getToken: () => 't', isOffline: () => true, fetchImpl });
  await assert.rejects(api.createCheckIn({}), NetworkError);
  assert.equal(calls.length, 0);
});

test('204 devuelve null', async () => {
  const { fetchImpl } = fakeFetch([{ status: 204 }]);
  const api = createApi({ baseUrl: '', getToken: () => 't', fetchImpl });
  assert.equal(await api.unpair(), null);
});

function memoryStorage() {
  const data = new Map();
  return { getItem: (k) => data.get(k) ?? null, setItem: (k, v) => data.set(k, String(v)) };
}

test('la cola guarda los check-ins sin red y los manda después, en orden', async () => {
  const queue = createQueue(memoryStorage());
  queue.push({ emotion: 'good' });
  queue.push({ emotion: 'sad' });

  const sent = [];
  let online = false;
  const send = async (p) => {
    if (!online) throw new NetworkError();
    sent.push(p.emotion);
  };

  assert.equal(await queue.flush(send), 0);
  assert.equal(queue.size(), 2);

  online = true;
  assert.equal(await queue.flush(send), 2);
  assert.deepEqual(sent, ['good', 'sad']);
  assert.equal(queue.size(), 0);
});

test('la cola descarta lo que el servidor rechaza (422) para no atascarse', async () => {
  const queue = createQueue(memoryStorage());
  queue.push({ emotion: 'mal-formado' });
  queue.push({ emotion: 'good' });
  const send = async (p) => {
    if (p.emotion === 'mal-formado') throw new ApiError(422, {});
  };
  await queue.flush(send);
  assert.equal(queue.size(), 0);
});

test('la cola aguanta datos guardados rotos', () => {
  const storage = memoryStorage();
  storage.setItem('mando.checkins', '{no es json');
  assert.equal(createQueue(storage).size(), 0);
});
