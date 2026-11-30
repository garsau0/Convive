// Vibración. En la pulsera real vibra el propio mando; en el simulador usamos la vibración del
// navegador (solo funciona en Android con Chrome) y siempre dibujamos el patrón, para que se vea
// también en un portátil o un iPhone.

/**
 * Hace vibrar el dispositivo con un patrón [vibra, pausa, vibra, ...] en milisegundos.
 * Devuelve true si el navegador lo ha aceptado.
 */
export function vibrate(pattern, nav = globalThis.navigator) {
  if (!nav || typeof nav.vibrate !== 'function') return false;
  try {
    return nav.vibrate(pattern) === true;
  } catch {
    return false;
  }
}

/** Para en seco una vibración en curso. */
export function stopVibration(nav = globalThis.navigator) {
  if (nav && typeof nav.vibrate === 'function') nav.vibrate(0);
}

/**
 * Un patrón -> lista de tramos { on, ms }, alternando vibración y pausa.
 * [150, 120, 150] -> [{on: true, ms: 150}, {on: false, ms: 120}, {on: true, ms: 150}]
 */
export function segments(pattern) {
  return pattern.map((ms, i) => ({ on: i % 2 === 0, ms }));
}

/** Duración total en milisegundos. */
export function totalMs(pattern) {
  return pattern.reduce((sum, ms) => sum + ms, 0);
}

/**
 * Un patrón -> SVG con barras (vibra) y huecos (pausa), a escala. No se anima: es una imagen fija.
 */
export function patternToSvg(pattern, { height = 24, width = 160 } = {}) {
  const total = totalMs(pattern);
  let x = 0;
  const bars = segments(pattern)
    .map(({ on, ms }) => {
      const w = (ms / total) * width;
      const bar = on ? `<rect x="${x.toFixed(1)}" y="0" width="${w.toFixed(1)}" height="${height}" rx="3" fill="currentColor"/>` : '';
      x += w;
      return bar;
    })
    .join('');
  return `<svg viewBox="0 0 ${width} ${height}" width="${width}" height="${height}" focusable="false" aria-hidden="true">${bars}</svg>`;
}
