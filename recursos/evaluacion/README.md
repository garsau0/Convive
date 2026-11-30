# Recursos derivados de la evaluación

Estas tablas recogen resultados derivados de las cuatro evaluaciones locales E0–E3.

- `resumen-evaluaciones.json`: resultados y condiciones resumidas.
- `evolucion-evaluaciones.csv`, `evolucion-categorias.csv`, `evolucion-causas-raiz.csv`, `evolucion-reglas-axe.csv`: evolución histórica.
- `matriz-historica.csv`: una fila por identificador de prueba; `responsive-aules.csv`: ocho mediciones; `mediciones-acceso.csv`: ambos temas por evaluación.
- [Hallazgos](hallazgos-y-correcciones.md), [metodología](metodologia.md), [limitaciones](limitaciones.md) y [evaluación completa](../../documentacion/evaluacion-de-accesibilidad.md).
- `graficos/`: SVG estáticos con título, descripción, valores visibles y tablas equivalentes en la evaluación.

Las causas pueden solaparse; los nodos repetidos no son elementos únicos. Las 194 ocurrencias incompletas de E3 no son infracciones confirmadas.

El script [`generar-recursos.py`](generar-recursos.py) documenta la derivación de tablas y SVG. Espera archivos intermedios de los informes históricos bajo `pruebas-e2e/informes/`; esos insumos privados no están en el ZIP. No hace falta ejecutarlo para leer los recursos incluidos. Tampoco se incluyen capturas de la aplicación, sesiones ni informes HTML originales.
