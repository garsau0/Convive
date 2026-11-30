# Convive

![Identidad de Convive: dos manos estrechadas dentro de un corazón](backend/public/convive-logo.svg)

**Pedir ayuda con menos barreras. Dar al centro contexto para responder.**

Convive es un prototipo tecnológico de apoyo a la convivencia escolar. Busca que el alumnado pueda pedir ayuda aunque no pueda explicar lo que ocurre en ese momento, y que el equipo educativo pueda responder y dar seguimiento. El proyecto nació en el [reto Educación](https://hackathonaccesibilidad.es/navilens/retoeducacion) del [I Hackathon de Tecnologías Accesibles e Inclusivas — Alicante 2026](https://hackathonaccesibilidad.es/). El reto se centró en alumnado con autismo (TEA) y/o discapacidad intelectual, con necesidades de apoyo y formas de comunicación diversas.

Convive aplica la accesibilidad universal a la convivencia escolar: explora cómo reducir barreras físicas con una pulsera simulada que representa relieves; digitales, con navegación por teclado y etiquetas para lectores de pantalla; y comunicativas, con pictogramas y la posibilidad de pedir ayuda sin hablar ni escribir.

La demostración conecta una pulsera **simulada en el navegador** con una web para el profesorado y coordinación. Una pulsación puede comunicar malestar o pedir ayuda; el equipo educativo recibe el aviso, interviene y puede consultar otros registros para valorar un seguimiento. También hay canales distintos para avisar sobre una zona o contar lo observado como testigo. La solución incorpora dos [códigos QR accesibles NaviLens](#acceso-desde-el-entorno-físico-mediante-navilens) que permiten abrir desde un móvil el formulario de testigos o el simulador de la pulsera. La demostración utiliza datos sintéticos.

[Demostración guiada](DEMOSTRACION.md) · [Instalación desde los archivos distribuidos](INSTALACION.md) · [Documentación](documentacion/indice.md) · [Equipo y créditos](#equipo-y-créditos) · [Repositorio público previsto](https://github.com/garsau0/Convive)

## El problema: una señal se puede perder antes de que alguien la entienda

Hablar, escribir o encontrar a una persona de confianza puede ser difícil en medio del recreo, en un pasillo o bajo estrés. Buscar un teléfono, iniciar sesión o completar un formulario añade pasos justo cuando hace falta avisar. Quien presencia una exclusión también puede tener dudas sobre cómo comunicarla. Para el profesorado, una observación en el patio y otra en el aula pueden llegar por canales diferentes. Para coordinación, reunirlas con la asistencia o los antecedentes requiere tiempo y criterio: una coincidencia merece una pregunta, pero admite muchas explicaciones.

Convive se centra en un recorrido concreto: facilitar el primer aviso, reunirlo con el contexto que necesita el profesorado y dar continuidad a la respuesta del centro. Distingue lo que alguien **comunica**, lo que una persona profesional **registra** y lo que el sistema **calcula**. El equipo educativo puede usar los indicios para decidir dónde observar, cuándo conversar y cómo acompañar, sin deducir culpabilidades o confirmar acoso.

## Funcionalidades principales

- **Comunicación emocional y solicitud de ayuda** desde la pulsera simulada, tras emparejarla.
- **Acceso móvil mediante NaviLens** al formulario anónimo de testigos y al simulador de la pulsera.
- **Avisos de zona, atención y cierre de solicitudes** desde el tablero del equipo educativo.
- **Registro de incidencias y revisión de testimonios**, con dictado local e interpretación de relatos mediante IA opcional.
- **Seguimiento del alumnado**, visualización de patrones por zonas e información académica de contexto en Aules.

## Un gesto sencillo para pedir ayuda

**Bien**, **Regular** y **Mal** registran cómo dice encontrarse la persona. **Necesito ayuda** envía una solicitud urgente. Una persona adulta empareja previamente el navegador con un código asociado a un alumno de demostración. Después basta una pulsación: no hay que escribir, elegir la gravedad ni explicar los hechos. La idea física permitiría prescindir de un teléfono personal; esta demostración sí necesita un navegador en un equipo conectado.

El orden fijo, los pictogramas, el texto y las formas ofrecen referencias distintas. Los puntos y el anillo ilustran relieves que se podrían explorar al tacto en un mando futuro; la pantalla los representa visualmente y simula la luz y los patrones de vibración. La vibración real depende del dispositivo y del navegador. No se acredita fabricación, facilidad de pulsación, autonomía ni adecuación física para todas las personas. [Dispositivo, emparejamiento y gestión de errores](documentacion/simulador.md).

## Del aviso a la intervención

1. El alumno pulsa **Necesito ayuda**. La plataforma identifica al alumno a través del emparejamiento y crea una solicitud o reutiliza la que sigue abierta. Si no recibe una zona explícita, puede estimarla por horario; no hay seguimiento de posición en tiempo real.
2. En **Avisos**, el profesorado ve las solicitudes pendientes y en camino. Al pulsar **Voy yo**, alguien asume la atención. El simulador consulta el estado y muestra el cambio cuando lo recibe.
3. La intervención sucede en el centro. Al cerrar el aviso, la persona autorizada escribe una nota breve. Si hace falta un registro formal, **Registrar incidencia** es un paso aparte.
4. **Alumnado** reúne registros, contexto y señales explicadas en la ficha. **Zonas** ayuda a ver dónde y cuándo se concentran avisos de zona e incidencias. **Testigos**, reservado a coordinación, permite revisar relatos y, cuando procede, convertirlos en incidencias.

Un aviso de zona indica un lugar, sin asociar un alumno. Puede generarse con el [pulsador independiente](documentacion/simulador.md#pulsadores-de-zona), en `/mando/zona.html`, o desde el simulador autenticado del panel. Un relato de testigo recoge una observación sin solicitar cuenta. Una incidencia recoge la revisión profesional; un indicador muestra una coincidencia de datos.

## Diseñado para reducir pasos y barreras

Para el alumnado, el emparejamiento se hace antes de necesitar ayuda. El mensaje inicial no exige conocer el procedimiento del centro ni elaborar un relato. Para el profesorado, un tablero reúne avisos, el buscador recupera fichas autorizadas y el formulario permite seleccionar alumnado, escribir o dictar y revisar la información antes de guardarla. Para coordinación, las tablas de zonas y Aules facilitan consultar agregados y la bandeja de testigos permite partir del relato recibido sin volver a copiarlo.

Los códigos NaviLens complementan los pictogramas y el lenguaje claro: ofrecen un acceso directo desde el móvil y reducen la necesidad de recordar una dirección web o navegar por menús antes de comunicar algo.

La accesibilidad también cuenta para los profesionales. Las interfaces usan controles HTML, etiquetas, foco visible, navegación por teclado y mensajes de estado. Hay temas claro y oscuro, diseño adaptable y tablas que acompañan las visualizaciones de zonas. El dictado tiene alternativa escrita. La revisión histórica combina escenarios automatizados y hallazgos de revisión manual; la presencia de estas medidas no prueba que todos los recorridos funcionen con cada tecnología de asistencia. Tampoco se ha medido el ahorro de tiempo ni la facilidad de uso con alumnado real. [Pantallas y experiencia de uso](documentacion/funcionalidades.md) · [Accesibilidad universal](documentacion/accesibilidad.md).

## Acceso desde el entorno físico mediante NaviLens

Los dos códigos QR accesibles son un puente entre el centro educativo y Convive. Se propone imprimirlos y colocarlos en **aulas, pasillos, entradas, patios y zonas comunes**, acompañados de un texto que explique qué abre cada uno. Así, desde el lugar donde se necesita comunicar algo, una persona puede abrir la herramienta con **NaviLens GO** o un **lector QR compatible**.

| Comunicación anónima de testigos | Simulador de la pulsera |
|:---:|:---:|
| <img src="recursos/navilens/aviso-anonimo.png" width="230" alt="Código NaviLens para abrir el formulario de comunicación anónima de testigos"> | <img src="recursos/navilens/simulador-pulsera.png" width="230" alt="Código NaviLens para abrir el simulador de la pulsera"> |
| Abre el formulario de testigos para comunicar lo observado sin iniciar sesión. | Abre el simulador para comunicar emociones o solicitar ayuda después de emparejarlo. |
| [Descargar PDF imprimible del formulario de testigos](recursos/navilens/aviso-anonimo.pdf) | [Descargar PDF imprimible del simulador de la pulsera](recursos/navilens/simulador-pulsera.pdf) |

Los códigos ya están generados y utilizan enlaces intermediarios vinculados al entorno de demostración actual. Su colocación física es una propuesta. Antes de usarlos en otro centro o servidor, comprueba o adapta sus destinos. Consulta la [guía de colocación](recursos/navilens/README.md).

## Seguimiento e inteligencia artificial

Las **reglas programadas** buscan patrones como solicitudes repetidas, incidencias vinculadas o cambios en las emociones comunicadas. Las instantáneas académicas pueden aportar contexto, pero por sí solas no elevan el nivel de atención. La asistencia y los avisos de conducta se consultan como contexto; no alimentan directamente las ocho reglas. Cobertura parcial significa que faltan datos para interpretar el resultado. [Reglas y umbrales](documentacion/reglas-de-deteccion.md).

**Whisper** convierte voz en texto en el navegador tras descargar el modelo; la grabación no se envía al servidor para transcribirla. **OpenRouter**, opcional y desactivado por defecto, puede proponer campos de una incidencia. Se usa expresamente en modo demo y puede enviar un relato parcialmente seudonimizado y datos de contexto a un proveedor externo. La persona profesional revisa y decide qué guardar; siempre puede completar el formulario manualmente. [Uso de IA](documentacion/inteligencia-artificial.md) · [Privacidad y seguridad](documentacion/privacidad.md).

## Arquitectura en una mirada

![Diagrama: simulador, profesorado y testigos se conectan a Laravel; Laravel lee y escribe en PostgreSQL.](recursos/diagramas/arquitectura.svg)

El **simulador HTML y JavaScript** comunica con la API de Laravel; la **web de profesionales y testigos** usa PHP, Blade, Livewire, Flux, Alpine.js y Tailwind CSS. Laravel verifica permisos y conserva registros en **PostgreSQL**. El dictado corre en el navegador; la interpretación externa de relatos es opcional. **Aules** presenta instantáneas, asistencia y avisos de conducta disponibles en la base local: esta copia no acredita una sincronización activa. [Arquitectura técnica](documentacion/arquitectura.md) · [Modelo de datos](documentacion/modelo-de-datos.md) · [API](documentacion/api.md).

## Qué se ha evaluado

| Evaluación histórica | Instrumento | Superadas | Fallidas | Omitidas |
|---|---|---:|---:|---:|
| E0 | R0 | 249 | 103 | 0 |
| E1 | R0 | 249 | 103 | 0 |
| E2 | R0 | 344 | 8 | 0 |
| E3 | R1 | 352 | 0 | 0 |

Entre E1 y E2 se recuperaron **95 pruebas tras corregir el producto**. Las ocho restantes se completaron en E3 tras corregir un selector ambiguo del instrumento en Aules. En E3 quedaron 194 comprobaciones de contraste sin resolución automática: 192 del plano de Zonas y dos del botón de clave de acceso.

E3 registró cero ocurrencias confirmadas de infracciones axe-core atribuibles al producto en los escenarios evaluados. **E3 es anterior a la versión funcional entregada (`78ed347`)**; desde los últimos cambios no se ha repetido la batería completa. [Resultados, gráficos y límites](documentacion/evaluacion-de-accesibilidad.md) · [Matriz y datos derivados](recursos/evaluacion/README.md).

Las [evaluaciones manuales complementarias posteriores a E3](documentacion/evaluaciones-manuales-posteriores-a-e3.md) motivaron cambios en validación, anuncios y foco. En Firefox se verificaron correcciones técnicas localizadas, pero la última comunicación confirmó que **persisten dificultades de navegación en Firefox** y no permite dar por superada la reevaluación con NVDA. Para la demostración se prefiere Chrome o Chromium, a partir del funcionamiento comunicado en Chrome. La entrega es un MVP y no declara conformidad WCAG global.

## Probar la entrega

La [guía de instalación](INSTALACION.md) prepara Laravel y PostgreSQL mediante Docker Compose/Sail o con herramientas locales. Incluye cómo crear las cuentas sintéticas y cómo conectar el simulador al backend. La [demostración](DEMOSTRACION.md) propone un recorrido breve de 3–5 minutos y uno ampliado de 10–15. Con Node también se puede abrir solo el simulador: la API falsa permite probar los botones, pero no demuestra la recepción de avisos en Laravel.

Para mostrar el paso del espacio físico a la web, empieza por el [recorrido móvil con NaviLens](DEMOSTRACION.md#recorrido-móvil-con-navilens): abre el formulario de testigos con un código y el simulador de la pulsera con el otro.

El MVP necesita conexión para enviar ayuda y no sustituye los protocolos del centro. Antes de un uso real quedan por validar el dispositivo con personas usuarias, la accesibilidad en más entornos, la seguridad, la gobernanza de datos de menores y el impacto educativo. [Limitaciones](documentacion/limitaciones.md) · [Evolución posible](documentacion/hoja-de-ruta.md).

## Contenido de la entrega

| Ruta | Contenido |
|---|---|
| [`backend/`](backend/) | Web docente y pública, API, migraciones, datos sintéticos y pruebas PHP. |
| [`simulator/`](simulator/) | Simuladores de pulsera y de botón de zona, y pruebas JavaScript. |
| [`pruebas-e2e/`](pruebas-e2e/) | Instrumento de pruebas de navegador y configuración de ejemplo. |
| [`documentacion/`](documentacion/indice.md) | Guías funcionales, técnicas, de accesibilidad y privacidad. |
| [`recursos/`](recursos/) | Diagramas, [códigos NaviLens imprimibles](recursos/navilens/README.md) y evidencias históricas derivadas: matriz, CSV, JSON y gráficos. |
| [`docs/`](docs/README.md) · [`infra/moodle/`](infra/moodle/README.md) | Referencias de diseño y API e infraestructura Moodle independiente. |
| [`deploy.sh`](deploy.sh) · [`scripts/`](scripts/) | Despliegue histórico y utilidades de la aplicación. La instalación desde ZIP tiene su propia guía. |

La copia incluye archivos de bloqueo y plantillas de configuración. Las dependencias instaladas, la configuración privada y los informes originales de pruebas se generan o gestionan por separado.

## Equipo y créditos

Convive se desarrolló en el marco del **I Hackathon de Tecnologías Accesibles e Inclusivas — Alicante 2026**. El equipo estuvo integrado por:

- Nicolás Mazzilli Bruno
- Santiago Ramírez López
- Gonzalo Mosqueda Herrera
- Daniel García Saugar
- Eric Ramos Pastor

## Créditos y licencias

- **Pictogramas:** Sergio Palao; procedencia [ARASAAC](https://arasaac.org/); titular Gobierno de Aragón (España); licencia **CC BY-NC-SA**. El simulador incluye pictogramas locales y los datos de demostración también contienen referencias a pictogramas remotos.
- **Atkinson Hyperlegible:** Copyright 2020 Braille Institute of America, Inc. Los textos de la SIL Open Font License se conservan [en el backend](backend/public/fonts/OFL-Atkinson-Hyperlegible.txt) y [en el simulador](simulator/assets/fonts/OFL.txt).
- **Identidad gráfica:** [Heart Handshake de Lucide](https://lucide.dev/icons/heart-handshake), con su [aviso de licencia ISC](recursos/LUCIDE-LICENSE.txt).
- **Códigos QR accesibles:** generados mediante NaviLens. Los PDF originales se conservan en [los recursos imprimibles de Convive](recursos/navilens/README.md).
- **Dependencias:** los manifiestos y archivos de bloqueo identifican las bibliotecas, sujetas a sus propias licencias. Los pesos de Whisper se descargan durante el uso y no se incluyen.

La copia no incluye una licencia global de Convive. El campo MIT del manifiesto `backend/composer.json` procede de la plantilla Laravel y no establece una licencia para el conjunto.
