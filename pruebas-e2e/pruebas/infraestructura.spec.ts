import { test, expect } from '@playwright/test';
import { analizarAccesibilidad, exigirSinViolaciones } from '../utilidades/accesibilidad';
import { restringirRed } from '../utilidades/configuracion';

test.beforeEach(async ({ page }) => restringirRed(page));

test('Chromium carga un documento sintético', async ({ page }) => {
  await page.setContent('<!doctype html><html lang="es"><head><title>Prueba</title></head><body><h1>Hola</h1></body></html>');
  await expect(page.getByRole('heading', { name: 'Hola' })).toBeVisible();
});

test('axe detecta un botón sintético sin nombre', async ({ page }, info) => {
  await page.setContent('<!doctype html><html lang="es"><head><title>Prueba</title></head><body><main><button></button></main></body></html>');
  const resultados = await analizarAccesibilidad(page, info, 'boton-sin-nombre');
  expect(resultados.violations.map(regla => regla.id)).toContain('button-name');
});

test('axe analiza un documento sintético semántico', async ({ page }, info) => {
  await page.setContent('<!doctype html><html lang="es"><head><title>Ejemplo</title></head><body><main><h1>Ejemplo</h1><label for="nombre">Nombre</label><input id="nombre"><button>Guardar</button></main></body></html>');
  const resultados = await analizarAccesibilidad(page, info, 'documento-semantico');
  exigirSinViolaciones(resultados);
});
