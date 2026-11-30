import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, type TestInfo } from '@playwright/test';

// axe-core 4.14 no contiene reglas etiquetadas wcag22a.
export const etiquetasWCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

export async function analizarAccesibilidad(page: Page, info: TestInfo, estado: string, region?: string) {
  let analizador = new AxeBuilder({ page }).withTags(etiquetasWCAG);
  if (region) analizador = analizador.include(region);
  const resultados = await analizador.analyze();
  await info.attach(`axe-${estado}`, {
    body: Buffer.from(JSON.stringify(resultados, null, 2)),
    contentType: 'application/json',
  });
  return resultados;
}

export function exigirSinViolaciones(resultados: Awaited<ReturnType<typeof analizarAccesibilidad>>) {
  expect(resultados.violations, 'Violaciones de axe-core; detalles completos en el adjunto JSON').toEqual([]);
}
