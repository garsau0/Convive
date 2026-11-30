# Metodología y reproducción

## Evaluación histórica

E0–E2 utilizaron R0 y E3 R1; R1 cambia exclusivamente el locator de Grupo en las ocho pruebas responsive de Aules. La matriz conserva 352 identificadores y escenarios. Las reglas axe usadas llevan etiquetas `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa` y `wcag22aa`. La prueba sintética `button-name` comprueba que el instrumento detecta un botón sin nombre.

E3 se ejecutó con Node 26.13.1, npm 12.2.3, Playwright 1.65.1, axe 4.14.1 y Chromium headless shell 159.0.8154.6 en Arch Linux, con un worker, cero reintentos y timeout 45 s. Cuatro resoluciones y dos temas se aplican según categoría; hay perfiles público, docente y coordinación. Las pruebas representativas no recorren todas las combinaciones.

## Preparación para una nueva ejecución

Para repetir la evaluación, usa un entorno local aislado y datos sintéticos. Se necesitan Node y npm, Docker y Laravel Sail, recursos frontend compilados, backend y simulador locales, y cuentas sintéticas docente y coordinación preparadas. Desde `backend/`, la documentación del instrumento indica `./vendor/bin/sail up -d` y `./vendor/bin/sail npm run build`; no ejecutarlos sobre datos reales sin revisar sus efectos.

Desde `pruebas-e2e/`, instalar dependencias y navegador según el README del instrumento con `npm ci` y `npx playwright install chromium`. Crear `.env` local desde `.env.example` y configurar en privado `DOCENTE_EMAIL`, `DOCENTE_PASSWORD`, `COORDINACION_EMAIL` y `COORDINACION_PASSWORD`; opcionalmente `CONVIVE_URL`, `SIMULADOR_URL` y `CHROMIUM_EXECUTABLE_PATH`. No incluir valores ni sesiones en documentación o control de versiones. El instrumento solo admite orígenes HTTP(S) locales.

```bash
npm run comprobar-tipos
npx playwright test --list
CAPTURAS_E2E=1 npm run pruebas
npm run informe
```

Existen scripts `pruebas:infraestructura`, `pruebas:accesibilidad`, `pruebas:navegacion`, `pruebas:teclado`, `pruebas:foco` y `pruebas:responsive`. Una selección por categoría no reemplaza la batería completa. El descubrimiento no demuestra ejecución ni ausencia de omisiones.

Los informes activos se guardan en `informes/html/` y `informes/resultados.json`; capturas y trazas en `resultados/`. Una ejecución posterior puede sobrescribirlos: conservarlos por separado antes de repetir. Las sesiones se reutilizan por perfil durante la ejecución y pueden contener cookies. Informes, capturas y trazas pueden contener datos o credenciales: no compartir sin revisión. Los `incomplete` requieren revisión; cero infracciones no equivale a conformidad WCAG.
