import { test, expect } from '@playwright/test';
import { restringirRed } from '../utilidades/configuracion';
import { abrirPantalla, pantallas, pestañas } from '../utilidades/pantallas';
import { tabularHasta } from '../utilidades/teclado';

test('tema | simulador de zona | cambio con control real | público | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'zona-simulador' && p.estado === 'controles-abiertos')!);
  const oscuro = page.getByRole('radio', { name: 'Oscuro', exact: true });
  await oscuro.check();
  await expect(oscuro).toBeChecked();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
  await expect.poll(() => page.evaluate(() => localStorage.getItem('mando.theme'))).toBe('dark');
});

test('tema | apariencia | selección con control real | docente | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'apariencia')!);
  const oscuro = page.getByRole('radio', { name: 'Oscuro', exact: true });
  await oscuro.click();
  await expect(oscuro).toBeChecked();
  await expect(page.locator('html')).toHaveClass(/(?:^|\s)dark(?:\s|$)/);
  await expect.poll(() => page.evaluate(() => localStorage.getItem('flux.appearance'))).toBe('dark');
});

test('teclado | simulador de zona | controles | público | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'zona-simulador' && p.estado === 'inicial')!);
  const resumen = page.getByText('Controles del simulador', { exact: true });
  await tabularHasta(page, resumen); await page.keyboard.press('Enter');
  await expect(page.getByLabel('Zona donde está el botón')).toBeVisible();
  await page.keyboard.press('Tab'); await expect(page.getByLabel('Zona donde está el botón')).toBeFocused();
  await page.keyboard.press('Shift+Tab'); await expect(resumen).toBeFocused();
  await page.keyboard.press('Space'); await expect(page.getByLabel('Zona donde está el botón')).toBeHidden();
});

test('teclado | testigo público | campo obligatorio y error | público | portátil', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'testigo-publico' && p.estado === 'validacion-vacia')!);
  const relato = page.getByLabel('Cuéntanos qué ha pasado (obligatorio)');
  await expect(relato).toHaveAttribute('aria-required', 'true');
  await expect(relato).toHaveAttribute('aria-invalid', 'true');
  await expect(relato).toHaveAccessibleDescription(/No escribas tu nombre/);
  await expect(relato).toHaveAccessibleDescription(/Cuéntanos brevemente/);
  await tabularHasta(page, relato);
  await expect(relato).toBeFocused();
  await page.keyboard.press('Tab');
  await expect(page.getByLabel('Ubicación (opcional)')).toBeFocused();
  await page.keyboard.press('Shift+Tab'); await expect(relato).toBeFocused();
});

for (const tamaño of [{ nombre: 'escritorio', width: 1920, height: 1080 }, { nombre: 'movil', width: 390, height: 844 }]) {
  test(`teclado | alumnado | más filtros | docente | ${tamaño.nombre}`, async ({ page }) => {
    await restringirRed(page); await page.setViewportSize(tamaño);
    await abrirPantalla(page, pantallas.find(p => p.id === 'alumnado' && p.estado === 'inicial')!);
    const boton = page.getByRole('button', { name: 'Más filtros' });
    const filtro = page.getByLabel('Motivo observado');
    await expect(boton).toHaveAttribute('aria-expanded', 'false'); await expect(filtro).toBeHidden();
    await tabularHasta(page, boton); await page.keyboard.press('Enter');
    await expect(boton).toHaveAttribute('aria-expanded', 'true'); await expect(boton).toBeFocused();
    await page.keyboard.press('Tab'); await expect(filtro).toBeFocused();
    await page.keyboard.press('Shift+Tab'); await expect(boton).toBeFocused();
    await page.keyboard.press('Space'); await expect(boton).toHaveAttribute('aria-expanded', 'false');
    await expect(filtro).toBeHidden();
    await page.keyboard.press('Tab'); await expect(filtro).not.toBeFocused();
  });
}

test('teclado | ficha | flechas, inicio, fin y panel | docente | escritorio', async ({ page }) => {
  await restringirRed(page);
  await abrirPantalla(page, pantallas.find(p => p.id === 'ficha' && p.estado === 'pestana-resumen')!);
  const primera = page.getByRole('tab', { name: 'Resumen', exact: true });
  await tabularHasta(page, primera);
  await page.keyboard.press('Tab');
  await expect(page.getByRole('tabpanel', { name: 'Resumen' })).toBeFocused();
  await page.keyboard.press('Shift+Tab');
  await expect(primera).toBeFocused();
  for (const [tecla, nombre] of [['ArrowRight', 'Bienestar'], ['End', 'Incidencias'], ['Home', 'Resumen'], ['ArrowLeft', 'Incidencias']]) {
    await page.keyboard.press(tecla);
    const tab = page.getByRole('tab', { name: nombre, exact: true });
    await expect(tab).toBeFocused(); await expect(tab).toHaveAttribute('aria-selected', 'true');
    const id = await tab.getAttribute('aria-controls');
    expect(id).toBeTruthy();
    await expect(page.locator(`[id="${id}"]`)).toBeVisible();
    for (const otro of pestañas.filter(n => n !== nombre)) {
      const idOtro = await page.getByRole('tab', { name: otro, exact: true }).getAttribute('aria-controls');
      expect(idOtro).toBeTruthy();
      await expect(page.locator(`[id="${idOtro}"]`)).toBeHidden();
    }
  }
  const tab = page.getByRole('tab', { name: 'Incidencias', exact: true });
  await page.keyboard.press('Tab'); await expect(page.getByRole('tabpanel', { name: 'Incidencias' })).toBeFocused();
  await page.keyboard.press('Shift+Tab'); await expect(tab).toBeFocused();
});
