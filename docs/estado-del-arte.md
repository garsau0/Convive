# Contexto de diseño: comunicación, apoyo y convivencia

Estas referencias motivaron el diseño. No son una evaluación de Convive ni una comparación de productos.

- La [nota de Autismo España sobre acoso escolar y alumnado con autismo](https://autismo.org.es/wp-content/uploads/2022/11/20221103_NdP_DiaInternacionalContraElAcosoEscolar.pdf) ayuda a situar las dificultades para identificar y comunicar el acoso.
- El [reto Educación del hackathon de Alicante 2026](https://hackathonaccesibilidad.es/navilens/retoeducacion) fue el punto de partida para explorar cómo facilitar la comunicación del alumnado y apoyar la prevención y la coordinación en el centro.
- El trabajo previo exploró códigos accesibles en zonas, acompañamiento entre iguales y apoyos visuales para entrevistas. La entrega incluye una ficha web de zona, un botón fijo simulado, un formulario público de testigo y [dos códigos NaviLens imprimibles](../recursos/navilens/README.md) como accesos directos a la demo. No se acredita señalización instalada, mediación automatizada ni conexión con protocolos de la administración.

## Del reto al prototipo

Pedir ayuda mediante una explicación verbal o escrita puede exigir demasiado en el momento en que ocurre un problema. La propuesta busca reducir esa barrera para alumnado con formas diversas de comunicación, incluidas las personas con discapacidad intelectual. También busca que el profesorado y coordinación puedan relacionar observaciones dispersas. El diseño separa la solicitud del alumno, la comunicación de un testigo, el registro profesional y las señales calculadas. Esa separación permite usar la información para formular preguntas y decidir un seguimiento sin inferir automáticamente acoso.

El [diseño de interacción](design.md) exploró distintos dispositivos y recorridos. La versión entregada combina simulación web, [panel profesional y formulario de testigo](../documentacion/arquitectura.md), y registros sintéticos; incorpora pictogramas, lenguaje directo, apoyo visual y acceso por teclado. El dictado en navegador y la interpretación externa opcional de relatos son apoyos de entrada, con [alcance y tratamiento separados](../documentacion/inteligencia-artificial.md).

## Evaluación y conclusiones

La [evaluación automatizada E0–E3](../documentacion/evaluacion-de-accesibilidad.md) comparó cuatro campañas sobre una matriz común; permitió distinguir fallos de producto, fallos del instrumento y comprobaciones incompletas. Las [revisiones complementarias con NVDA](../documentacion/evaluaciones-manuales-posteriores-a-e3.md) revelaron dificultades de interacción que la batería no cubre. La investigación técnica acotó causas y permitió verificar correcciones locales; la última comprobación comunicada confirma problemas que persisten en Firefox.

El MVP muestra una vía técnicamente integrada de comunicación y seguimiento. La evidencia de interfaz no demuestra impacto educativo, adecuación de un dispositivo físico ni conformidad global de accesibilidad. La [hoja de ruta](../documentacion/hoja-de-ruta.md) plantea validación participativa y evolución; las [limitaciones](../documentacion/limitaciones.md) delimitan qué debe verificarse antes de una implantación.
