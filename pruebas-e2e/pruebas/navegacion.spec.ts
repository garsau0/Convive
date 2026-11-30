import { test, expect } from '@playwright/test';
import { restringirRed } from '../utilidades/configuracion';
import { abrirPantalla, pantallas } from '../utilidades/pantallas';

test('navegación | simulador de zona a pulsera | público | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'zona-simulador' && p.estado === 'controles-abiertos')!);
  await page.getByRole('link', { name: 'Ir al simulador de la pulsera del alumno' }).click();
  await expect(page.getByRole('heading', { name: 'Emparejar el mando' })).toBeVisible();
});

for (const tamaño of [{ nombre: 'escritorio', width: 1920, height: 1080 }, { nombre: 'movil', width: 390, height: 844 }]) {
  test(`navegación | menú principal y secciones | docente | ${tamaño.nombre}`, async ({ page }) => {
    await restringirRed(page); await page.setViewportSize(tamaño);
    await abrirPantalla(page, pantallas.find(p => p.id === 'avisos' && p.estado === 'inicial')!);
    const nav = page.getByRole('navigation', { name: 'Navegación principal' }).filter({ visible: true });
    for (const [enlace, titulo] of [['Alumnado', 'Alumnado'], ['Zonas', 'Zonas'], ['Aules', 'Aules'], ['Registrar incidencia', 'Registrar incidencia'], ['Avisos', 'Avisos']]) {
      await nav.getByRole('link', { name: enlace, exact: true }).click();
      await expect(page.getByRole('heading', { name: titulo, exact: true })).toBeVisible();
      await expect(page).not.toHaveURL(/\/login/);
    }
  });

  test(`navegación | alumnado y regreso desde ficha | docente | ${tamaño.nombre}`, async ({ page }) => {
    await restringirRed(page); await page.setViewportSize(tamaño);
    await abrirPantalla(page, pantallas.find(p => p.id === 'alumnado' && p.estado === 'inicial')!);
    const enlace = page.getByRole('link', { name: /^Abrir ficha de / }).first();
    test.skip(await enlace.count() === 0, 'NO EJECUTADA: no hay alumnado visible');
    await enlace.click(); await expect(page.getByRole('tablist', { name: 'Secciones de la ficha' })).toBeVisible();
    await page.getByRole('link', { name: 'Volver a Alumnado' }).click();
    await expect(page.getByRole('heading', { name: 'Alumnado', exact: true })).toBeVisible();
  });

  test(`navegación | testigos mediante menú | coordinación | ${tamaño.nombre}`, async ({ page }) => {
    await restringirRed(page); await page.setViewportSize(tamaño);
    await abrirPantalla(page, pantallas.find(p => p.id === 'testigos')!);
    await page.getByRole('navigation', { name: 'Navegación principal' }).filter({ visible: true }).getByRole('link', { name: 'Avisos', exact: true }).click();
    await page.getByRole('navigation', { name: 'Navegación principal' }).filter({ visible: true }).getByRole('link', { name: 'Testigos', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Testigos', exact: true })).toBeVisible();
  });
}
