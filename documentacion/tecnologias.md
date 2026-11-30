# Tecnologías

Las restricciones declaradas y las versiones fijadas son distintas; los archivos de bloqueo no prueban qué está instalado o desplegado.

| Área | Tecnología y función | Restricción / versión fijada cuando consta |
|---|---|---|
| Lenguaje y servidor | PHP y Laravel: web, API, validación y datos | Raíz PHP `^8.3`; dependencias de pruebas requieren al menos 8.4; Sail 8.5. Laravel `^13.17`, bloqueo `v13.44.1`. |
| Autenticación | Fortify y Sanctum: cuentas y tokens | Fortify `^1.37.2`, bloqueo `v1.44.0`; Sanctum `^4.0`, `v4.5.0`. |
| Interfaz | Blade, Livewire y Flux: vistas y componentes interactivos | Livewire `^4.1`, `v4.4.10`; Flux `^2.13.1`, `v2.22.0`. |
| Interacción | Alpine.js: estado local de componentes y dictado | Versión efectiva pendiente de confirmar en dependencias distribuidas. |
| Estilos | Tailwind CSS | `^4.0.7`, bloqueo `4.3.5`. |
| Compilación | Vite Plus, complemento Laravel | `vite-plus` `1.8.0`; alias de Vite `8.3.8001`. |
| Voz | Transformers.js, Whisper ONNX y WASM en navegador | `@huggingface/transformers` `^4.3.2`, bloqueo `4.3.2`; modelo `onnx-community/whisper-base`, `q8`. |
| IA externa | OpenRouter mediante cliente HTTP de Laravel | Modelo configurable; por defecto `openrouter/free`; no se fija una versión del modelo. |
| Datos | PostgreSQL | Compose usa imagen `postgres:18-alpine`; la versión exacta de imagen no está fijada por resumen. |
| Contenedores | Docker Compose, Laravel Sail | Sail `^1.53`, bloqueo `v1.71.0`, runtime PHP 8.5; simulador con `node:24-alpine`. |
| Desarrollo | Composer, npm, Pest, Pint, Larastan | Pest `^5.3`, bloqueo `v5.3.7`; Larastan `^3.9`, `v3.15.0`. |
| Simulador | HTML, CSS y JavaScript; Node para servidor local | `node >=20`; sin dependencias declaradas en `simulator/package.json`. |
| Pruebas de navegador | Playwright y axe para escenarios automáticos | Playwright `1.65.1`, `@axe-core/playwright` `4.14.1`, TypeScript `7.0.2`. [Entorno históricamente evaluado](evaluacion-de-accesibilidad.md#metodología-herramientas-y-entorno). |

Las tecnologías web facilitan compartir una interfaz semántica entre dispositivos, pero no garantizan accesibilidad por sí mismas. Fuentes: `backend/composer.json`, `backend/composer.lock`, `backend/package.json`, `backend/package-lock.json`, `backend/compose.yaml`, `simulator/package.json`.
