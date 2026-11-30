import { test, expect } from '@playwright/test';
import { restringirRed } from '../utilidades/configuracion';
import { abrirPantalla, pantallas } from '../utilidades/pantallas';
import { indicadorFoco, tabularHasta } from '../utilidades/teclado';

test('foco | simulador de zona | indicador y orden | público | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'zona-simulador' && p.estado === 'inicial')!);
  const boton = page.getByRole('button', { name: 'Avisar' });
  await tabularHasta(page, boton); await indicadorFoco(boton);
  await page.keyboard.press('Tab');
  const controles = page.getByText('Controles del simulador', { exact: true });
  await expect(controles).toBeFocused();
  await page.keyboard.press('Shift+Tab'); await expect(boton).toBeFocused();
});

test('foco | alumnado | búsqueda y actualización Livewire | docente | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'alumnado' && p.estado === 'inicial')!);
  const busqueda = page.getByLabel('Buscar alumno');
  await tabularHasta(page, busqueda); await indicadorFoco(busqueda);
  await page.keyboard.type('zzzxqv-sin-resultados-98765');
  await expect(page.getByText('No hay alumnos con estos filtros.')).toBeVisible();
  await expect(busqueda).toBeFocused();
  await page.keyboard.press('Tab'); await expect(page.getByLabel('Grupo', { exact: true })).toBeFocused();
  await page.keyboard.press('Shift+Tab'); await expect(busqueda).toBeFocused();
});

test('foco | alumnado | tabla y descripción accesible | docente | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'alumnado' && p.estado === 'inicial')!);
  const enlace = page.getByRole('link', { name: /^Abrir ficha de / }).first();
  test.skip(await enlace.count() === 0, 'NO EJECUTADA: no hay alumnos visibles');
  await expect(page.getByRole('columnheader', { name: 'Alumno', exact: true })).toBeVisible();
  await expect(page.getByRole('columnheader', { name: 'Nivel de atención' })).toBeVisible();
  await expect(enlace).toHaveAccessibleDescription(/pulsera/i);
  await tabularHasta(page, enlace); await indicadorFoco(enlace);
  await page.keyboard.press('Shift+Tab');
  await expect(enlace).not.toBeFocused();
  await page.keyboard.press('Tab'); await expect(enlace).toBeFocused();
});

test('foco | avisos | sondeo Livewire conserva control | docente | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'avisos' && p.estado === 'inicial')!);
  const boton = page.getByRole('button', { name: 'Todos', exact: true });
  await tabularHasta(page, boton);
  const respuesta = page.waitForResponse(r => /\/livewire(?:-[^/]+)?\/update/.test(new URL(r.url()).pathname) && r.request().method() === 'POST', { timeout: 15000 });
  await respuesta;
  await expect(boton).toBeFocused();
});
