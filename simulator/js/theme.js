// Tema claro u oscuro. Por defecto, el del sistema (navegador o móvil); en los controles se puede
// fijar "Claro" u "Oscuro". Se guarda en el navegador y vale para la pulsera y el botón de zona.
// Los colores están en css/styles.css con light-dark(): aquí solo se elige cuál.

const KEY = 'mando.theme';
export const THEMES = ['system', 'light', 'dark'];

/** Un valor guardado o elegido → 'system', 'light' o 'dark' (cualquier otra cosa, 'system'). */
export function normalizeTheme(value) {
  return THEMES.includes(value) ? value : 'system';
}

export function readTheme(storage) {
  try {
    return normalizeTheme(storage.getItem(KEY));
  } catch {
    return 'system';
  }
}

/** 'system' quita data-theme (manda color-scheme: light dark); 'light' o 'dark' lo fijan. */
export function applyTheme(theme, root = document.documentElement) {
  const value = normalizeTheme(theme);
  if (value === 'system') root.removeAttribute('data-theme');
  else root.dataset.theme = value;
  return value;
}

/**
 * Conecta los botones de opción del tema (name="theme"). Devuelve una función para fijar el tema
 * desde fuera (p. ej. "Volver al perfil del servidor" lo deja en 'system').
 */
export function bindThemeControl(radios, storage) {
  const set = (theme) => {
    const value = applyTheme(theme);
    try {
      storage.setItem(KEY, value);
    } catch {
      // Sin almacenamiento: el tema vale hasta recargar.
    }
    for (const radio of radios) radio.checked = radio.value === value;
    return value;
  };
  const current = applyTheme(readTheme(storage));
  for (const radio of radios) {
    radio.checked = radio.value === current;
    radio.addEventListener('change', (e) => set(e.target.value));
  }
  return set;
}
