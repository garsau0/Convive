import { defineConfig, devices } from '@playwright/test';
import { configuracion } from './utilidades/configuracion';
import { randomUUID } from 'node:crypto';

process.env.CONVIVE_E2E_EJECUCION ||= randomUUID();

export default defineConfig({
  testDir: './pruebas',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 45_000,
  expect: { timeout: 8_000 },
  outputDir: 'resultados',
  reporter: [
    ['list'],
    ['html', { outputFolder: 'informes/html', open: 'never' }],
    ['json', { outputFile: 'informes/resultados.json' }],
  ],
  use: {
    baseURL: configuracion.convive,
    headless: true,
    viewport: { width: 1366, height: 768 },
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
    launchOptions: { executablePath: configuracion.chromium },
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'], viewport: { width: 1366, height: 768 } } }],
});
