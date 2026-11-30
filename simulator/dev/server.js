// Servidor de desarrollo del simulador. SIN dependencias (solo Node 20+).
//
// - Sirve la carpeta simulator/ en http://127.0.0.1:5173
// - Y una API FALSA en /api/v1 que cumple docs/api/openapi.yaml, con datos inventados.
//   Las peticiones de ayuda avanzan solas: Enviado -> lo ha visto (5 s) -> viene (10 s) -> Ya está (40 s).
//
// No es el backend: sirve para desarrollar el simulador y como plan B de la demo.
//
//   node dev/server.js                 # solo en este ordenador
//   HOST=0.0.0.0 node dev/server.js    # para abrirlo desde un móvil en la misma red

import { createServer, request } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';
import { DEMO_PAIRING_CODE, MOCK_ZONE_KEY, ZONE_ALERT_GROUP_MS, ZONES } from '../js/config.js';

const ROOT = resolve(fileURLToPath(new URL('..', import.meta.url)));
const PORT = Number(process.env.PORT) || 5173;
const HOST = process.env.HOST || '127.0.0.1';
const API_PROXY_TARGET = process.env.API_PROXY_TARGET;

// ---------- Datos inventados (los mismos del ejemplo del contrato) ----------

const PAIRING_CODE = DEMO_PAIRING_CODE; // reutilizable aquí, para que lo prueben varias personas
const TOKEN_PREFIX = 'dev-';

const STUDENT = {
  id: 7,
  display_name: 'Lucas',
  group: '1º B',
  avatar_url: null,
  accessibility_profile: {
    communication_mode: 'pictograms_text',
    read_aloud: false,
    text_scale: 1,
    high_contrast: false,
    reduce_motion: true,
    sounds: false,
    vibration: true,
    ask_who: false,
  },
  trusted_adults: [
    { id: 3, name: 'Ana', role_label: 'Tu tutora', photo_url: null, pictogram_url: null },
    { id: 5, name: 'Pedro', role_label: 'Tu profe de PT', photo_url: null, pictogram_url: null },
  ],
};

const ZONE = {
  code: 'patio-pista',
  name: 'Patio: pista',
  type: 'playground',
  pictogram_url: null,
  nearest_help: 'Conserjería está al lado de la puerta azul.',
};

const TIMELINE = [
  { afterMs: 5_000, status: 'seen', field: 'seen_at' },
  { afterMs: 10_000, status: 'on_the_way', field: 'on_the_way_at' },
  { afterMs: 40_000, status: 'resolved', field: 'resolved_at' },
];
const LEVEL_ORDER = ['uncomfortable', 'scared', 'urgent'];

const helpRequests = new Map();
const zoneAlerts = []; // avisos de los botones de zona: sin ningún dato de quién pulsa
const checkIns = [];
let nextId = 1;

const now = () => new Date().toISOString();
const isOpen = (r) => ['sent', 'seen', 'on_the_way'].includes(r.status);

/** Avanza la petición según el tiempo que ha pasado (sin temporizadores). */
function advance(request) {
  if (!isOpen(request)) return request;
  const elapsed = Date.now() - request._createdMs;
  for (const step of TIMELINE) {
    if (elapsed >= step.afterMs && request[step.field] === null) {
      request.status = step.status;
      request[step.field] = new Date(request._createdMs + step.afterMs).toISOString();
      if (step.status === 'on_the_way') request.responder = request.target_adult ?? STUDENT.trusted_adults[0];
    }
  }
  return request;
}

const publicView = ({ _createdMs, ...rest }) => rest;
const publicZoneAlert = ({ _lastMs, ...rest }) => rest;

// ---------- API ----------

function send(res, status, body) {
  res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' });
  res.end(body === undefined ? '' : JSON.stringify(body));
}

async function readJson(req) {
  let raw = '';
  for await (const chunk of req) raw += chunk;
  try {
    return raw ? JSON.parse(raw) : {};
  } catch {
    return null;
  }
}

const validation = (field, message) => ({ message, errors: { [field]: [message] } });

async function handleApi(req, res, path) {
  const method = req.method;

  if (method === 'GET' && path === '/health') return send(res, 200, { status: 'ok' });

  if (method === 'POST' && path === '/devices/pair') {
    const body = await readJson(req);
    if (body?.pairing_code !== PAIRING_CODE) {
      return send(res, 422, validation('pairing_code', 'El código no es válido.'));
    }
    return send(res, 201, { data: { token: `${TOKEN_PREFIX}${Date.now()}`, student: STUDENT } });
  }

  // Botón de zona: se autentica con la clave de la zona, no con el token de la pulsera.
  if (method === 'POST' && path === '/zone-alerts') {
    if (req.headers['x-zone-key'] !== MOCK_ZONE_KEY) {
      return send(res, 401, { message: 'La clave de la zona no es válida.' });
    }
    const body = await readJson(req);
    const zone = ZONES.find((z) => z.code === body?.zone_code);
    if (!body?.zone_code) return send(res, 422, validation('zone_code', 'Falta la zona.'));
    if (!zone) return send(res, 404, { message: 'No encontrado.' });

    const now = Date.now();
    const recent = zoneAlerts.find((a) => a.zone.code === zone.code && now - a._lastMs < ZONE_ALERT_GROUP_MS);
    if (recent) {
      // Igual que el contrato: se agrupa y se suma la pulsación.
      recent.presses += 1;
      recent._lastMs = now;
      recent.last_pressed_at = new Date(now).toISOString();
      console.log(`botón de zona: ${zone.name}, ${recent.presses} pulsaciones (agrupado)`);
      return send(res, 200, { data: publicZoneAlert(recent) });
    }
    const alert = {
      id: nextId++,
      zone: { code: zone.code, name: zone.name, type: 'other', pictogram_url: null, nearest_help: null },
      presses: 1,
      created_at: new Date(now).toISOString(),
      last_pressed_at: new Date(now).toISOString(),
      _lastMs: now,
    };
    zoneAlerts.push(alert);
    console.log(`botón de zona: aviso nuevo en ${zone.name}`);
    return send(res, 201, { data: publicZoneAlert(alert) });
  }

  const auth = req.headers.authorization ?? '';
  if (!auth.startsWith(`Bearer ${TOKEN_PREFIX}`)) return send(res, 401, { message: 'Unauthenticated.' });

  if (method === 'DELETE' && path === '/devices/current') return send(res, 204);
  if (method === 'GET' && path === '/me') return send(res, 200, { data: STUDENT });

  if (method === 'POST' && path === '/check-ins') {
    const body = await readJson(req);
    const emotions = ['good', 'okay', 'bad', 'sad', 'angry', 'scared', 'dont_know'];
    const moments = ['arrival', 'after_break', 'other'];
    if (!emotions.includes(body?.emotion)) return send(res, 422, validation('emotion', 'Emoción no válida.'));
    if (!moments.includes(body?.moment)) return send(res, 422, validation('moment', 'Momento no válido.'));
    const checkIn = { id: nextId++, emotion: body.emotion, moment: body.moment, zone_code: body.zone_code ?? null, created_at: now() };
    checkIns.push(checkIn);
    console.log(`check-in: ${checkIn.emotion} (${checkIn.moment})`);
    return send(res, 201, { data: checkIn });
  }

  if (method === 'POST' && path === '/help-requests') {
    const body = await readJson(req);
    if (!LEVEL_ORDER.includes(body?.level)) return send(res, 422, validation('level', 'Nivel no válido.'));
    const open = [...helpRequests.values()].map(advance).find(isOpen);
    if (open) {
      // Igual que el contrato: no se duplica; se sube el nivel si hace falta.
      if (LEVEL_ORDER.indexOf(body.level) > LEVEL_ORDER.indexOf(open.level)) open.level = body.level;
      return send(res, 200, { data: publicView(open) });
    }
    const target = STUDENT.trusted_adults.find((a) => a.id === body.target_adult_id) ?? null;
    const request = {
      id: nextId++,
      level: body.level,
      status: 'sent',
      zone: ZONE,
      target_adult: target,
      responder: null,
      created_at: now(),
      seen_at: null,
      on_the_way_at: null,
      resolved_at: null,
      cancelled_at: null,
      _createdMs: Date.now(),
    };
    helpRequests.set(request.id, request);
    console.log(`petición de ayuda #${request.id}: ${request.level} (source: ${body.source ?? 'app'})`);
    return send(res, 201, { data: publicView(request) });
  }

  if (method === 'GET' && path === '/help-requests/active') {
    const open = [...helpRequests.values()].map(advance).find(isOpen) ?? null;
    return send(res, 200, { data: open && publicView(open) });
  }

  const match = path.match(/^\/help-requests\/(\d+)(\/cancel)?$/);
  if (match) {
    const request = helpRequests.get(Number(match[1]));
    if (!request) return send(res, 404, { message: 'No encontrado.' });
    if (method === 'GET' && !match[2]) return send(res, 200, { data: publicView(advance(request)) });
    if (method === 'POST' && match[2]) {
      advance(request);
      if (isOpen(request)) {
        request.status = 'cancelled';
        request.cancelled_at = now();
      }
      return send(res, 200, { data: publicView(request) });
    }
  }

  return send(res, 404, { message: 'No encontrado.' });
}

// ---------- Ficheros ----------

const TYPES = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.png': 'image/png',
  '.svg': 'image/svg+xml',
  '.json': 'application/json; charset=utf-8',
  '.woff2': 'font/woff2',
  '.txt': 'text/plain; charset=utf-8',
};

async function handleStatic(res, path) {
  const file = resolve(join(ROOT, normalize(path === '/' ? '/index.html' : path)));
  if (!file.startsWith(ROOT + sep) || file.includes(`${sep}dev${sep}`) || file.includes(`${sep}test${sep}`)) {
    res.writeHead(404).end();
    return;
  }
  try {
    const content = await readFile(file);
    if (file === join(ROOT, 'zona.html')) {
      res.writeHead(200, { 'Content-Type': TYPES['.html'], 'Cache-Control': 'no-store' });
      res.end(API_PROXY_TARGET ? content : content.toString('utf8').replace(
        'name="convive-zone-mode" content="real"',
        'name="convive-zone-mode" content="mock"',
      ));
      return;
    }
    res.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream' });
    res.end(content);
  } catch {
    res.writeHead(404).end();
  }
}

createServer(async (req, res) => {
  const url = new URL(req.url, 'http://localhost');
  if (url.pathname === '/mando') {
    res.writeHead(308, { Location: `/mando/${url.search}` }).end();
    return;
  }
  const pathname = url.pathname.startsWith('/mando/')
    ? url.pathname.slice('/mando'.length)
    : url.pathname;
  const demoZoneRoute = pathname === '/zone-alerts' && ['GET', 'HEAD', 'POST'].includes(req.method);
  try {
    if (API_PROXY_TARGET && (demoZoneRoute || pathname.startsWith('/api/v1/'))) {
      const upstreamPath = demoZoneRoute ? '/mando/zone-alerts' : `${pathname}${url.search}`;
      const upstream = request(new URL(upstreamPath, API_PROXY_TARGET), {
        method: req.method,
        headers: { ...req.headers, host: new URL(API_PROXY_TARGET).host },
      }, (response) => {
        res.writeHead(response.statusCode, response.headers);
        response.pipe(res);
      });
      upstream.on('error', () => {
        if (!res.headersSent) res.writeHead(502);
        res.end();
      });
      req.pipe(upstream);
    } else if (pathname.startsWith('/api/v1/')) await handleApi(req, res, pathname.slice('/api/v1'.length));
    else await handleStatic(res, decodeURIComponent(pathname));
  } catch (error) {
    console.error(error);
    send(res, 500, { message: 'Error del servidor de desarrollo.' });
  }
}).listen(PORT, HOST, () => {
  console.log(`Simulador: http://${HOST === '0.0.0.0' ? 'localhost' : HOST}:${PORT}/?code=${PAIRING_CODE}`);
});
