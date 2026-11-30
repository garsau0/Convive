import { expect, test, type Page } from '@playwright/test';
import { configuracion, credenciales, disponible } from './configuracion';
import { iniciarSesion } from './autenticacion';

type Perfil = 'publico' | 'docente' | 'coordinacion';
export type Pantalla = {
  id: string; estado: string; perfil: Perfil; ruta: string; encabezado: string;
  simulador?: boolean; principal?: boolean; preparar?: (page: Page) => Promise<void>;
};

async function abrirFicha(page: Page) {
  const enlace = page.getByRole('link', { name: /^Abrir ficha de / }).first();
  test.skip(await enlace.count() === 0, 'NO EJECUTADA: no hay alumnado accesible en los datos sintéticos');
  await enlace.click();
  await expect(page.getByRole('tablist', { name: 'Secciones de la ficha' })).toBeVisible();
}

export const pestañas = ['Resumen', 'Bienestar', 'Aules y asistencia', 'Historial', 'Incidencias'];

export const pantallas: Pantalla[] = [
  { id: 'acceso', estado: 'inicial', perfil: 'publico', ruta: '/login', encabezado: 'Iniciar sesión', principal: true },
  { id: 'testigo-publico', estado: 'formulario', perfil: 'publico', ruta: '/testigo', encabezado: '¿Qué has visto?', principal: true },
  { id: 'testigo-publico', estado: 'validacion-vacia', perfil: 'publico', ruta: '/testigo', encabezado: '¿Qué has visto?', preparar: async p => {
    await p.getByRole('button', { name: 'Enviar aviso' }).click();
    await expect(p.getByLabel('Cuéntanos qué ha pasado (obligatorio)')).toHaveAttribute('aria-invalid', 'true');
    await expect(p.getByText('Cuéntanos brevemente qué has visto.')).toBeVisible();
  } },
  { id: 'pulsera', estado: 'sin-emparejar', perfil: 'publico', ruta: '/', encabezado: 'Emparejar el mando', simulador: true, principal: true },
  { id: 'zona-simulador', estado: 'inicial', perfil: 'publico', ruta: '/zona.html', encabezado: 'Patio: pista trasera', simulador: true, principal: true },
  { id: 'zona-simulador', estado: 'controles-abiertos', perfil: 'publico', ruta: '/zona.html', encabezado: 'Patio: pista trasera', simulador: true, preparar: async p => {
    await p.getByText('Controles del simulador', { exact: true }).click();
    await expect(p.getByLabel('Zona donde está el botón')).toBeVisible();
  } },
  { id: 'avisos', estado: 'inicial', perfil: 'docente', ruta: '/dashboard', encabezado: 'Avisos', principal: true },
  { id: 'avisos', estado: 'historico-abierto', perfil: 'docente', ruta: '/dashboard', encabezado: 'Avisos', preparar: async p => {
    const summary = p.getByText(/^Historial de hoy/); await summary.click();
    await expect(summary.locator('..')).toHaveAttribute('open', '');
  } },
  { id: 'alumnado', estado: 'inicial', perfil: 'docente', ruta: '/alumnado', encabezado: 'Alumnado', principal: true },
  { id: 'alumnado', estado: 'filtros-abiertos', perfil: 'docente', ruta: '/alumnado', encabezado: 'Alumnado', preparar: async p => {
    await p.getByRole('button', { name: 'Más filtros' }).click();
    await expect(p.getByLabel('Motivo observado')).toBeVisible();
  } },
  { id: 'alumnado', estado: 'sin-resultados', perfil: 'docente', ruta: '/alumnado', encabezado: 'Alumnado', preparar: async p => {
    await p.getByLabel('Buscar alumno').fill('zzzxqv-sin-resultados-98765');
    await expect(p.getByText('No hay alumnos con estos filtros.')).toBeVisible();
  } },
  { id: 'alumnado', estado: 'busqueda-con-resultados', perfil: 'docente', ruta: '/alumnado', encabezado: 'Alumnado', preparar: async p => {
    const enlace = p.getByRole('link', { name: /^Abrir ficha de / }).first();
    test.skip(await enlace.count() === 0, 'NO EJECUTADA: no hay alumnado accesible');
    const nombre = (await enlace.getAttribute('aria-label'))!.replace('Abrir ficha de ', '');
    await p.getByLabel('Buscar alumno').fill(nombre);
    await expect(p.getByRole('status').filter({ hasText: `Búsqueda: ${nombre}` })).toHaveCount(1);
    await expect(p.getByRole('link', { name: `Abrir ficha de ${nombre}` })).toBeVisible();
  } },
  ...pestañas.map(nombre => ({
    id: 'ficha', estado: `pestana-${nombre.toLowerCase().replaceAll(' ', '-')}`, perfil: 'docente' as const,
    ruta: '/alumnado', encabezado: 'Alumnado', preparar: async (p: Page) => {
      await abrirFicha(p); await p.getByRole('tab', { name: nombre, exact: true }).click();
      await expect(p.getByRole('tab', { name: nombre, exact: true })).toHaveAttribute('aria-selected', 'true');
      await expect(p.getByRole('tabpanel', { name: nombre })).toBeVisible();
    },
  })),
  { id: 'aules', estado: 'inicial', perfil: 'docente', ruta: '/panel/aules', encabezado: 'Aules', principal: true },
  { id: 'zonas', estado: 'inicial', perfil: 'docente', ruta: '/zonas', encabezado: 'Zonas', principal: true },
  { id: 'incidencia', estado: 'inicial', perfil: 'docente', ruta: '/incidencias/nueva', encabezado: 'Registrar incidencia', principal: true },
  { id: 'incidencia', estado: 'manual', perfil: 'docente', ruta: '/incidencias/nueva', encabezado: 'Registrar incidencia', preparar: async p => {
    await p.getByRole('button', { name: 'Completar manualmente' }).click();
    await expect(p.getByRole('heading', { name: 'Revisa y confirma' })).toBeVisible();
    await expect(p.getByLabel('Añadir otro alumno')).toBeVisible();
  } },
  { id: 'incidencia', estado: 'validacion-vacia', perfil: 'docente', ruta: '/incidencias/nueva', encabezado: 'Registrar incidencia', preparar: async p => {
    await p.getByRole('button', { name: 'Completar manualmente' }).click();
    const descripcion = p.getByLabel('Descripción objetiva (obligatorio)');
    await expect(descripcion).toHaveValue('');
    await p.getByRole('button', { name: 'Registrar incidencia', exact: true }).click();
    await expect(descripcion).toHaveAttribute('aria-invalid', 'true');
  } },
  { id: 'incidencia', estado: 'alumnado-seleccionado', perfil: 'docente', ruta: '/incidencias/nueva', encabezado: 'Registrar incidencia', preparar: async p => {
    await p.goto('/alumnado');
    const enlace = p.getByRole('link', { name: /^Abrir ficha de / }).first();
    test.skip(await enlace.count() === 0, 'NO EJECUTADA: no hay alumnado visible para seleccionar');
    const nombre = (await enlace.getAttribute('aria-label'))!.replace('Abrir ficha de ', '');
    await p.goto('/incidencias/nueva');
    await p.getByRole('button', { name: 'Completar manualmente' }).click();
    await p.getByLabel('Añadir otro alumno').fill(nombre);
    const resultado = p.getByRole('list', { name: 'Resultados de alumnado' }).getByRole('button', { name: `${nombre} ·`, exact: false });
    await expect(resultado).toBeVisible();
    await resultado.click();
    await expect(p.getByRole('button', { name: `Quitar a ${nombre}` })).toBeVisible();
    await expect(p.getByLabel('Participación')).toBeVisible();
  } },
  { id: 'testigos', estado: 'bandeja', perfil: 'coordinacion', ruta: '/testigos', encabezado: 'Testigos', principal: true },
  { id: 'testigos', estado: 'filtro-revisadas', perfil: 'coordinacion', ruta: '/testigos', encabezado: 'Testigos', preparar: async p => {
    const filtro = p.getByRole('button', { name: /^Revisadas/ });
    await filtro.click();
    await expect(filtro).toHaveAttribute('aria-pressed', 'true');
    await expect(p.getByRole('heading', { name: 'Comunicaciones revisadas' })).toBeVisible();
  } },
  { id: 'simulador-panel', estado: 'inicial', perfil: 'docente', ruta: '/panel/avisos-zona/simulador', encabezado: 'Simulador de pulsadores', principal: true },
  { id: 'perfil', estado: 'inicial', perfil: 'docente', ruta: '/settings/profile', encabezado: 'Ajustes', principal: true },
  { id: 'apariencia', estado: 'inicial', perfil: 'docente', ruta: '/settings/appearance', encabezado: 'Ajustes', principal: true },
];

export async function abrirPantalla(page: Page, pantalla: Pantalla) {
  const origen = pantalla.simulador ? configuracion.simulador : configuracion.convive;
  test.skip(!await disponible(origen), `NO EJECUTADA: servicio local ${pantalla.simulador ? 'simulador' : 'aplicación'} no disponible`);
  if (pantalla.perfil !== 'publico') {
    test.skip(!credenciales(pantalla.perfil), `NO EJECUTADA: faltan credenciales de ${pantalla.perfil}`);
    await iniciarSesion(page, pantalla.perfil);
  }
  const respuesta = await page.goto(new URL(pantalla.ruta, origen).href);
  expect(respuesta?.ok(), 'Pantalla no disponible o sin permisos').toBeTruthy();
  expect(new URL(page.url()).pathname, 'Redirección inesperada: posible falta de permisos o sesión').toBe(pantalla.ruta);
  await expect(page.getByRole('heading', { name: pantalla.encabezado, exact: true })).toBeVisible();
  if (pantalla.preparar) await pantalla.preparar(page);
}
