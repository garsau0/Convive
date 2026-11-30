import { config } from 'dotenv';
import path from 'node:path';
import type { Page } from '@playwright/test';

config({ path: path.resolve(__dirname, '../.env'), quiet: true });

export function urlLocal(valor: string, nombre: string): string {
  const url = new URL(valor);
  if (!['http:', 'https:'].includes(url.protocol) ||
      !['localhost', '127.0.0.1', '[::1]'].includes(url.hostname) ||
      url.username || url.password || url.pathname !== '/' || url.search || url.hash) {
    throw new Error(`${nombre} debe ser un origen HTTP(S) local, sin credenciales ni ruta.`);
  }
  return url.origin;
}

export const configuracion = {
  convive: urlLocal(process.env.CONVIVE_URL || 'http://localhost', 'CONVIVE_URL'),
  simulador: urlLocal(process.env.SIMULADOR_URL || 'http://localhost:5174', 'SIMULADOR_URL'),
  chromium: process.env.CHROMIUM_EXECUTABLE_PATH || undefined,
};

export function credenciales(perfil: 'docente' | 'coordinacion') {
  const prefijo = perfil === 'docente' ? 'DOCENTE' : 'COORDINACION';
  const email = process.env[`${prefijo}_EMAIL`];
  const password = process.env[`${prefijo}_PASSWORD`];
  return email && password ? { email, password } : undefined;
}

export async function disponible(url: string): Promise<boolean> {
  try {
    await fetch(url, { redirect: 'manual', signal: AbortSignal.timeout(3000) });
    return true;
  } catch {
    return false;
  }
}

// Impide también recursos y redirecciones a destinos externos.
export async function restringirRed(page: Page): Promise<void> {
  await page.context().route('**/*', async route => {
    const url = new URL(route.request().url());
    if (['http:', 'https:'].includes(url.protocol) &&
        ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname)) {
      await route.continue();
    } else {
      await route.abort();
    }
  });
}
