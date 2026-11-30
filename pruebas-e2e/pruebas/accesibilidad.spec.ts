import { test } from '@playwright/test';
import { analizarAccesibilidad, exigirSinViolaciones } from '../utilidades/accesibilidad';
import { restringirRed } from '../utilidades/configuracion';
import { abrirPantalla, pantallas } from '../utilidades/pantallas';
import { resoluciones } from '../utilidades/responsive';
import { comprobarTema, prepararTema, type Tema } from '../utilidades/temas';

for (const pantalla of pantallas) for (const resolucion of resoluciones) for (const tema of ['claro', 'oscuro'] as Tema[]) {
  test(`axe | ${pantalla.id} | ${pantalla.estado} | ${pantalla.perfil} | ${resolucion.nombre} | ${tema}`, async ({ page }, info) => {
    await restringirRed(page);
    await page.setViewportSize(resolucion);
    await prepararTema(page, tema);
    await abrirPantalla(page, pantalla);
    await comprobarTema(page, tema, !!pantalla.simulador);
    const resultados = await analizarAccesibilidad(page, info, `${pantalla.id}-${pantalla.estado}-${resolucion.nombre}-${tema}`);
    exigirSinViolaciones(resultados);
  });
}
