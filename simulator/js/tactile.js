// Relieve de los botones: el símbolo que el alumno nota con el dedo.
//
// No es braille: en un botón pequeño no cabe una palabra en braille legible. Son símbolos
// sencillos y muy distintos entre sí:
//   - `dots`: puntos en relieve en fila (1, 2 o 3)
//   - `ring`: un anillo grande (círculo hueco)

const DOT = 14; // ancho de cada punto con su separación, en unidades del viewBox

/** Clave única de un relieve, para comprobar que no hay dos botones iguales al tacto. */
export function tactileKey(tactile) {
  if (tactile.shape === 'ring') return 'ring';
  if (tactile.shape === 'dots') return `dots-${tactile.count}`;
  throw new Error(`Relieve desconocido: "${tactile.shape}"`);
}

/** Dibujo del relieve en SVG. Es decorativo: el lector de pantalla lee el texto del botón. */
export function tactileToSvg(tactile, { height = 28 } = {}) {
  tactileKey(tactile); // valida la forma

  if (tactile.shape === 'ring') {
    return `<svg class="tactile-svg" viewBox="0 0 28 28" width="${height}" height="${height}" focusable="false" aria-hidden="true">`
      + '<circle cx="14" cy="14" r="10" fill="none" stroke="currentColor" stroke-width="4"/></svg>';
  }

  const count = tactile.count;
  if (!Number.isInteger(count) || count < 1 || count > 3) {
    throw new Error(`Número de puntos no válido: ${count}`);
  }
  const width = count * DOT;
  const dots = Array.from({ length: count }, (_, i) => `<circle cx="${i * DOT + DOT / 2}" cy="14" r="5" fill="currentColor"/>`).join('');
  return `<svg class="tactile-svg" viewBox="0 0 ${width} 28" width="${(width / 28) * height}" height="${height}" focusable="false" aria-hidden="true">${dots}</svg>`;
}
