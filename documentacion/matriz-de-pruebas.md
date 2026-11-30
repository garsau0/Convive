# Matriz de pruebas automatizadas

La [matriz histórica CSV](../recursos/evaluacion/matriz-historica.csv) contiene **352 filas**, una por identificador de prueba y proyecto Chromium. Los identificadores son claves técnicas de comparación, no personas. Los campos recogen archivo, título, categoría, pantalla, ruta nominal, perfil, resolución, tema, estado de interfaz, resultado y causas en E0–E3, conjunto R0/R1 y observación de comparabilidad. Un valor no parametrizado o no verificable no debe inferirse.

La correspondencia entre identificadores, títulos y archivos se verificó en las cuatro evaluaciones. Las ocho filas responsive de Aules conservan escenario y criterios pero cambian de locator en R1; las otras 344 conservan implementación. La [evaluación](evaluacion-de-accesibilidad.md) explica las limitaciones de esa comparación.

| Categoría | Escenarios | E3 superados |
|---|---:|---:|
| Matriz axe | 224 | 224 |
| Responsive | 104 | 104 |
| Navegación | 7 | 7 |
| Teclado y temas | 7 | 7 |
| Foco | 4 | 4 |
| Infraestructura e iniciales | 6 | 6 |
| Total | 352 | 352 |

La última categoría incluye una prueba axe del panel: ya está incluida en los seis casos. Las pantallas incluyen acceso, testigo, pulsera, simulador de zona, avisos, alumnado, ficha, Aules, zonas, incidencia, testigos, simulador del panel y ajustes; también hay pruebas no parametrizadas. Los estados, perfiles y rutas concretos figuran en cada fila.

La matriz axe combina estados previstos con cuatro resoluciones y dos temas; responsive usa solo pantallas principales. Navegación, teclado y foco usan combinaciones representativas, no todas las posibles. El detalle no demuestra cobertura exhaustiva de WCAG ni de todos los estados.
