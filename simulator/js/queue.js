// Cola de check-ins para cuando no hay conexión.
//
// docs/api.md: los check-ins se guardan y se envían al volver la conexión. Las peticiones de ayuda
// NO se guardan (o se envían en el momento, o el alumno ve "No hay internet. Busca a Ana.").

import { NetworkError } from './api.js';

const KEY = 'mando.checkins';
const MAX_ITEMS = 50;

export function createQueue(storage, key = KEY) {
  const read = () => {
    try {
      const items = JSON.parse(storage.getItem(key) ?? '[]');
      return Array.isArray(items) ? items : [];
    } catch {
      return [];
    }
  };
  const write = (items) => storage.setItem(key, JSON.stringify(items.slice(-MAX_ITEMS)));

  return {
    /** Guarda un check-in con la hora a la que se pulsó. */
    push(payload) {
      write([...read(), { payload, at: new Date().toISOString() }]);
    },

    size() {
      return read().length;
    },

    /**
     * Intenta enviarlos todos, en orden. Se detiene al primer fallo de red.
     * Los que el servidor rechaza (422) se descartan para no atascar la cola.
     * Devuelve cuántos ha quitado de la cola (enviados o descartados).
     */
    async flush(send) {
      const items = read();
      let sent = 0;
      for (const item of items) {
        try {
          await send(item.payload);
          sent += 1;
        } catch (error) {
          if (error instanceof NetworkError) break;
          if (error?.status === 422) {
            sent += 1; // se descarta
            continue;
          }
          write(items.slice(sent));
          throw error;
        }
      }
      write(items.slice(sent));
      return sent;
    },
  };
}
