import { expect, type Page, type TestInfo } from '@playwright/test';

export const resoluciones = [
  { nombre: 'escritorio', width: 1920, height: 1080 },
  { nombre: 'portatil', width: 1366, height: 768 },
  { nombre: 'movil', width: 390, height: 844 },
  { nombre: 'reflow', width: 320, height: 800 },
] as const;

export async function comprobarDesbordamiento(page: Page, info: TestInfo) {
  const datos = await page.evaluate(() => {
    const ancho = document.documentElement.clientWidth;
    const elementos = [...document.querySelectorAll('body *')].flatMap(elemento => {
      const e = elemento as HTMLElement;
      const estilo = getComputedStyle(e);
      const r = e.getBoundingClientRect();
      if (!r.width || !r.height || estilo.visibility !== 'visible' ||
          estilo.position === 'fixed' || e.closest('[hidden], [aria-hidden="true"], [inert]')) return [];
      // No confundir contenido interior desplazable con desbordamiento del documento.
      for (let p = e.parentElement; p && p !== document.body; p = p.parentElement) {
        if (['auto', 'scroll', 'hidden', 'clip'].includes(getComputedStyle(p).overflowX)) return [];
      }
      if (r.right <= ancho + 1 || r.left < 0) return [];
      return [{ etiqueta: e.tagName, id: e.id, derecha: Math.round(r.right), izquierda: Math.round(r.left) }];
    }).slice(0, 30);
    return { viewport: ancho, documento: document.documentElement.scrollWidth, diferencia: document.documentElement.scrollWidth - ancho, elementos };
  });
  await info.attach('desbordamiento-global', { body: Buffer.from(JSON.stringify(datos, null, 2)), contentType: 'application/json' });
  expect(datos.diferencia, `Desbordamiento global; detalles en adjunto: ${JSON.stringify(datos.elementos)}`).toBeLessThanOrEqual(1);
}
