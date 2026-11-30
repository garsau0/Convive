import { expect, type Locator, type Page } from '@playwright/test';

export async function tabularHasta(page: Page, destino: Locator, limite = 100) {
  for (let paso = 0; paso < limite; paso++) {
    if (await destino.evaluate(e => e === document.activeElement)) return;
    await page.keyboard.press('Tab');
  }
  await expect(destino, 'No se alcanzó el control con Tab').toBeFocused();
}

export async function indicadorFoco(destino: Locator) {
  await expect(destino).toBeFocused();
  await expect(destino).toBeVisible();
  await expect(destino).toBeInViewport();
  const estilo = await destino.evaluate(e => {
    const s = getComputedStyle(e);
    const r = e.getBoundingClientRect();
    const centro = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
    return { outline: s.outlineStyle, ancho: s.outlineWidth, sombra: s.boxShadow, borde: s.borderStyle,
      alcanzable: !!centro && (centro === e || e.contains(centro) || centro.contains(e)) };
  });
  expect(estilo.alcanzable, 'El centro del control enfocado está cubierto').toBeTruthy();
  expect(estilo.outline !== 'none' || estilo.sombra !== 'none' || estilo.borde !== 'none',
    'No se detectó outline, sombra ni borde; requiere revisión visual').toBeTruthy();
}
