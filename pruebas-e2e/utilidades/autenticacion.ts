import { expect, type BrowserContext, type Page } from '@playwright/test';
import { credenciales } from './configuracion';
import { existsSync, mkdirSync, readFileSync, chmodSync } from 'node:fs';
import path from 'node:path';

export async function iniciarSesion(page: Page, perfil: 'docente' | 'coordinacion') {
  const cuenta = credenciales(perfil);
  if (!cuenta) throw new Error(`Faltan credenciales del perfil ${perfil}.`);
  const ejecucion = process.env.CONVIVE_E2E_EJECUCION;
  if (!ejecucion || !/^[a-f0-9-]+$/.test(ejecucion)) throw new Error('Identificador de ejecución inválido.');
  const directorio = path.resolve(__dirname, '../sesiones');
  const archivo = path.join(directorio, `${ejecucion}-${perfil}.json`);
  if (existsSync(archivo)) {
    const estado = JSON.parse(readFileSync(archivo, 'utf8')) as { cookies: Parameters<BrowserContext['addCookies']>[0] };
    // Solo cookies: no mezclar preferencias de tema entre contextos.
    await page.context().addCookies(estado.cookies);
    const respuesta = await page.goto('/dashboard');
    if (!respuesta?.ok() || new URL(page.url()).pathname !== '/dashboard') {
      throw new Error(`Sesión ${perfil} caducada o sin permisos durante esta ejecución.`);
    }
    await expect(page.getByRole('navigation', { name: 'Navegación principal' }).filter({ visible: true })).toBeVisible();
    return;
  }
  await page.goto('/login');
  await page.getByLabel('Correo electrónico').fill(cuenta.email);
  await page.getByLabel('Contraseña', { exact: true }).fill(cuenta.password);
  await page.getByRole('button', { name: 'Iniciar sesión', exact: true }).click();
  try {
    if (await page.getByRole('heading', { name: '429', exact: true }).isVisible()) {
      throw new Error('Límite de solicitudes de acceso alcanzado (HTTP 429).');
    }
    await expect(page).toHaveURL(/\/dashboard(?:\?.*)?$/);
    await expect(page.getByRole('navigation', { name: 'Navegación principal' }).filter({ visible: true })).toBeVisible();
  } catch (error) {
    if (error instanceof Error && error.message.includes('HTTP 429')) throw error;
    throw new Error(`No se alcanzó el panel autenticado (${perfil}). Revisa las credenciales, la verificación y si se requiere doble factor.`);
  }
  mkdirSync(directorio, { recursive: true, mode: 0o700 });
  await page.context().storageState({ path: archivo });
  chmodSync(archivo, 0o600);
}
