import { test, expect } from '@playwright/test';
import { restringirRed } from '../utilidades/configuracion';
import { abrirPantalla, pantallas } from '../utilidades/pantallas';
import { comprobarDesbordamiento, resoluciones } from '../utilidades/responsive';
import { comprobarTema, prepararTema, type Tema } from '../utilidades/temas';

for (const pantalla of pantallas.filter(p => p.principal)) for (const resolucion of resoluciones) for (const tema of ['claro', 'oscuro'] as Tema[]) {
  test(`responsive | ${pantalla.id} | ${pantalla.estado} | ${pantalla.perfil} | ${resolucion.nombre} | ${tema}`, async ({ page }, info) => {
    await restringirRed(page);
    await page.setViewportSize(resolucion);
    await prepararTema(page, tema);
    await abrirPantalla(page, pantalla);
    await comprobarTema(page, tema, !!pantalla.simulador);
    await expect(page.getByRole('main')).toBeVisible();
    if (pantalla.perfil !== 'publico') {
      await expect(page.getByRole('navigation', { name: 'Navegación principal' }).filter({ visible: true })).toBeVisible();
    }
    if (pantalla.id === 'zonas') await expect(page.getByRole('region', { name: /Plano de zonas/ })).toBeVisible();
    if (pantalla.id === 'alumnado') await expect(page.getByLabel('Buscar alumno')).toBeVisible();
    if (pantalla.id === 'aules') await expect(page.getByRole('combobox', { name: 'Grupo', exact: true })).toBeVisible();
    if (pantalla.id === 'pulsera') await expect(page.getByRole('button', { name: 'Emparejar', exact: true })).toBeVisible();
    await comprobarDesbordamiento(page, info);
    if (process.env.CAPTURAS_E2E === '1' && pantalla.id !== 'perfil') {
      await page.screenshot({ path: info.outputPath(`${pantalla.id}-${pantalla.estado}-${resolucion.nombre}-${tema}.png`), fullPage: true });
    }
  });
}
