import { test, expect } from '@playwright/test';
import { analizarAccesibilidad, exigirSinViolaciones } from '../utilidades/accesibilidad';
import { iniciarSesion } from '../utilidades/autenticacion';
import { configuracion, credenciales, disponible, restringirRed } from '../utilidades/configuracion';

test.beforeEach(async ({ page }) => restringirRed(page));

test('Inicio de sesión: formulario inicial', async ({ page }, info) => {
  test.skip(!await disponible(configuracion.convive), 'NO EJECUTADA: aplicación local no disponible');
  const respuesta = await page.goto('/login');
  expect(respuesta?.ok(), 'El acceso debe responder correctamente').toBeTruthy();
  await expect(page.getByRole('heading', { name: 'Iniciar sesión' })).toBeVisible();
  await expect(page.getByLabel('Correo electrónico')).toBeVisible();
  await expect(page.getByLabel('Contraseña', { exact: true })).toBeVisible();
  await expect(page.getByRole('button', { name: 'Iniciar sesión', exact: true })).toBeVisible();
  exigirSinViolaciones(await analizarAccesibilidad(page, info, 'inicio-sesion'));
});

test('Panel docente: sesión autenticada y navegación principal', async ({ page }, info) => {
  test.skip(!await disponible(configuracion.convive), 'NO EJECUTADA: aplicación local no disponible');
  test.skip(!credenciales('docente'), 'NO EJECUTADA: faltan DOCENTE_EMAIL o DOCENTE_PASSWORD');
  await iniciarSesion(page, 'docente');
  const navegacion = page.getByRole('navigation', { name: 'Navegación principal' }).filter({ visible: true });
  await expect(navegacion.getByRole('link', { name: 'Avisos' })).toBeVisible();
  exigirSinViolaciones(await analizarAccesibilidad(page, info, 'panel-docente'));
});

test('Simulador: pantalla inicial sin emparejar', async ({ page }, info) => {
  test.skip(!await disponible(configuracion.simulador), 'NO EJECUTADA: simulador local no disponible');
  const respuesta = await page.goto(configuracion.simulador);
  expect(respuesta?.ok(), 'El simulador debe responder correctamente').toBeTruthy();
  await expect(page.getByRole('heading', { name: 'Emparejar el mando' })).toBeVisible();
  await expect(page.getByLabel('Código de 6 cifras')).toBeVisible();
  await expect(page.getByRole('button', { name: 'Emparejar', exact: true })).toBeVisible();
  await expect(page.getByRole('button', { name: 'Usar el código de prueba' })).toBeVisible();
  exigirSinViolaciones(await analizarAccesibilidad(page, info, 'simulador-sin-emparejar'));
});
