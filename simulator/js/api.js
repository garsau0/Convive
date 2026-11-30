// Cliente de la API de la app del alumno. Contrato: docs/api/openapi.yaml (fuente de verdad).

/** No hay conexión con el servidor (o el alumno está "fuera del centro"). */
export class NetworkError extends Error {
  constructor(message = 'Sin conexión') {
    super(message);
    this.name = 'NetworkError';
  }
}

/** El servidor ha respondido con un error. */
export class ApiError extends Error {
  constructor(status, body) {
    super(body?.message || `Error ${status}`);
    this.name = 'ApiError';
    this.status = status;
    this.body = body;
  }
}

/**
 * @param {object} options
 * @param {string} options.baseUrl - p. ej. "/api/v1" o "http://127.0.0.1:4010"
 * @param {() => string | null} options.getToken - token del dispositivo
 * @param {() => boolean} [options.isOffline] - true = simula estar fuera del centro
 * @param {typeof fetch} [options.fetchImpl]
 */
export function createApi({ baseUrl, getToken, isOffline = () => false, fetchImpl = globalThis.fetch }) {
  /**
   * `anonymous`: no se manda el token de la pulsera aunque lo haya (avisos de un botón de zona).
   */
  async function request(method, path, body, { headers: extra = {}, anonymous = false, expectedStatuses, ...fetchOptions } = {}) {
    if (isOffline()) throw new NetworkError('Fuera del centro');

    const headers = { Accept: 'application/json', ...extra };
    const token = anonymous ? null : getToken();
    if (token) headers.Authorization = `Bearer ${token}`;
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    let response;
    try {
      response = await fetchImpl(`${baseUrl}${path}`, {
        ...fetchOptions,
        method,
        headers,
        credentials: 'omit',
        body: body === undefined ? undefined : JSON.stringify(body),
      });
    } catch {
      throw new NetworkError();
    }

    if (response.status === 204 && !expectedStatuses) return null;

    let json = null;
    try {
      json = await response.json();
    } catch {
      // Respuesta sin JSON: se trata como error si el estado no es correcto.
    }
    if (!response.ok || (expectedStatuses && !expectedStatuses.includes(response.status))) {
      throw new ApiError(response.status, json);
    }

    // Las respuestas van envueltas en `data` (Laravel API Resources).
    return json && typeof json === 'object' && 'data' in json ? json.data : json;
  }

  function sendZoneAlert(zoneCode, headers, options = {}) {
    return request('POST', '/zone-alerts', { zone_code: zoneCode }, {
      ...options,
      headers,
      anonymous: true,
      expectedStatuses: [200, 201],
      redirect: 'error',
      signal: AbortSignal.timeout(10_000),
    });
  }

  return {
    health: () => request('GET', '/health'),
    pair: (pairingCode, deviceName) =>
      request('POST', '/devices/pair', { pairing_code: pairingCode, device_name: deviceName }),
    unpair: () => request('DELETE', '/devices/current'),
    me: () => request('GET', '/me'),
    createCheckIn: (payload) => request('POST', '/check-ins', payload),
    createHelpRequest: (payload) => request('POST', '/help-requests', payload),
    activeHelpRequest: () => request('GET', '/help-requests/active'),
    getHelpRequest: (id) => request('GET', `/help-requests/${id}`),
    cancelHelpRequest: (id) => request('POST', `/help-requests/${id}/cancel`),
    createZoneAlert: (zoneCode, zoneKey) =>
      sendZoneAlert(zoneCode, { 'X-Zone-Key': zoneKey }),
    listDemoZones: () =>
      request('GET', '/zone-alerts', undefined, {
        anonymous: true,
        expectedStatuses: [200],
        mode: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
        signal: AbortSignal.timeout(10_000),
      }),
    createDemoZoneAlert: (zoneCode) =>
      sendZoneAlert(zoneCode, { 'X-Convive-Demo': 'zone-alert' }, { mode: 'same-origin' }),
  };
}
