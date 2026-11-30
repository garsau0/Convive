import { expect, type Page } from '@playwright/test';
import { configuracion } from './configuracion';

export type Tema = 'claro' | 'oscuro';

export async function prepararTema(page: Page, tema: Tema) {
  await page.addInitScript(({ convive, simulador, valor }) => {
    if (location.origin === convive) localStorage.setItem('flux.appearance', valor);
    if (location.origin === simulador) localStorage.setItem('mando.theme', valor);
  }, { convive: configuracion.convive, simulador: configuracion.simulador, valor: tema === 'oscuro' ? 'dark' : 'light' });
}

export async function comprobarTema(page: Page, tema: Tema, simulador: boolean) {
  if (simulador) {
    await expect(page.locator('html')).toHaveAttribute('data-theme', tema === 'oscuro' ? 'dark' : 'light');
  } else if (tema === 'oscuro') {
    await expect(page.locator('html')).toHaveClass(/(?:^|\s)dark(?:\s|$)/);
  } else {
    await expect(page.locator('html')).not.toHaveClass(/(?:^|\s)dark(?:\s|$)/);
  }
}
