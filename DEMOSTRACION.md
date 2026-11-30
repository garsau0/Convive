# Demostración guiada

**Qué observar:** cuánto exige el primer gesto de pedir ayuda y qué información necesita después una persona responsable para actuar. La pulsera es una simulación web. La atención se representa como una intervención humana; el sistema registra sus estados.

## Antes del recorrido

Prepara la [instalación local](INSTALACION.md) y abre dos ventanas: Convive en `http://localhost:8000/login` y el simulador conectado en `http://localhost:5174/mando/`. Usa las [cuentas sintéticas de instalación](INSTALACION.md#3-abrir-y-comprobar): Ana (docente) o Marta (coordinación), según el recorrido. Empareja el mando con **Usar el código de prueba**. Se recomienda Chrome o Chromium para la demostración por el funcionamiento comunicado en Chrome; [persisten dificultades en Firefox y la reevaluación con NVDA sigue abierta](documentacion/evaluaciones-manuales-posteriores-a-e3.md). El dictado necesita permiso y origen seguro; la IA es opcional y requiere configuración externa.

Los seeders pueden dejar ya un aviso de Lucas **en camino**. En una instalación dedicada, entra primero como coordinación y, si aparece ese aviso, ciérralo con una nota sintética. Así podrás mostrar una solicitud nueva y la acción **Voy yo**. Si lo conservas abierto, la pulsación reutiliza ese aviso; no esperes una segunda tarjeta. Los fixtures dependen de la fecha de carga y varios módulos muestran periodos recientes.

## Recorrido móvil con NaviLens

Presenta los códigos en una hoja o en otra pantalla, como ejemplo de cómo se podrían colocar en aulas, pasillos, entradas, patios y zonas comunes. Desde un móvil con **NaviLens GO** o un **lector QR compatible**:

1. Escanea el [código de comunicación anónima de testigos (PDF)](recursos/navilens/aviso-anonimo.pdf). Muestra cómo se llega al formulario sin teclear la dirección ni buscarlo en un menú. Si realizas un envío de demostración, usa un relato sintético.
2. Escanea el [código del simulador de la pulsera (PDF)](recursos/navilens/simulador-pulsera.pdf). Abrirlo no empareja el dispositivo: completa el [emparejamiento de demostración](INSTALACION.md#3-abrir-y-comprobar) en ese navegador si aún no está vinculado. Después puedes mostrar **Bien**, **Regular**, **Mal** y **Necesito ayuda**.

Los enlaces intermediarios apuntan al **entorno de demostración actual**, no a tu instalación local. Si vas a mostrar la recepción en **Avisos** o **Testigos**, usa el panel del mismo entorno al que llegaste desde el código. Si la demo no está disponible o el dispositivo no puede leer los códigos, usa las direcciones directas de la instalación local: `http://localhost:8000/testigo` y `http://localhost:5174/mando/` desde el equipo que la ejecuta. Consulta las [indicaciones de impresión y colocación](recursos/navilens/README.md).

## Recorrido rápido · 3–5 minutos

| Paso | Acción | Qué debería mostrar el flujo |
|---|---|---|
| 1. La barrera | Imagina a un alumno que necesita ayuda pero aún no puede explicar qué sucede. Recorre los cuatro botones con Tab. | Cuatro controles en orden fijo, con texto, pictogramas y foco visible. |
| 2. El aviso | Pulsa **Necesito ayuda**. En **Avisos**, busca la tarjeta de Lucas; usa **Actualizar** si aún no aparece. | El simulador indica el estado y el tablero distingue la solicitud individual de los avisos de zona. |
| 3. La respuesta | En la solicitud pendiente, pulsa **Voy yo**. Observa el simulador. Tras representar la intervención, escribe una nota sintética y pulsa **Marcar como resuelto**. | El aviso pasa a **Avisos en camino** y el mando refleja el estado que devuelve la API. El cierre requiere nota. |
| 4. El seguimiento | Abre **Alumnado**, busca a Lucas y entra en la ficha. Consulta los motivos, el historial y la cobertura disponible. | Es posible ver el contexto del alumno; una señal muestra qué revisar, no qué ocurrió. |
| 5. Acceso digital | Activa el tema oscuro desde el menú o **Apariencia** y repite parte del flujo con teclado. | Etiquetas, foco y estados se pueden observar en ambos temas. Es un recorrido representativo. |

## Recorrido ampliado · 10–15 minutos

Continúa desde el cierre del aviso:

1. **Registra una observación** en `/incidencias/nueva`. Escribe, por ejemplo, «Lucas solicitó ayuda después del recreo. Tras hablar con él, acordamos revisar lo ocurrido con su persona de confianza». Elige **Completar manualmente**, verifica fecha, tipo y descripción. Busca «Lucas» en **Añadir otro alumno** y selecciona el resultado si no estaba ya incluido. Si el formulario ofrece coincidencias para resolver, recorre las opciones y pulsa **Confirmar alumno**; cambiar de opción no confirma. Revisa **Participación** y guarda. Consulta la ficha y distingue la incidencia de la nota de cierre del aviso.
2. **Compara las alternativas de entrada.** Si el navegador lo permite, dicta una frase sintética y corrige el texto antes de usarlo. La primera descarga del modelo puede demorar la prueba; se puede seguir escribiendo. Si OpenRouter está [configurado para demo](documentacion/inteligencia-artificial.md), en una nueva incidencia usa **Analizar relato con IA** y revisa lo propuesto. No des por validados los hechos ni guardes resultados sin revisar.
3. **Genera avisos de zona por dos interfaces.** En `http://localhost:5174/mando/zona.html?zone=patio-pista-trasera`, abre **Controles del simulador** si quieres cambiar de zona y pulsa **Avisar**. No hace falta introducir clave; esta vía requiere la API de demo habilitada. En `http://localhost:8000/panel/avisos-zona/simulador`, con sesión docente o de coordinación, prueba otra zona. Busca ambas en **Avisos** (`/dashboard`); si eliges la misma zona dentro de la ventana de agrupación, puede aumentar el recuento en la misma tarjeta. Asume la atención y registra una nota sintética al cerrar.
4. **Comunica lo observado.** En `/testigo`, escribe un relato sintético y envíalo. Entra como coordinación y abre **Testigos** (`/testigos`). Revisa la comunicación; puedes iniciar su conversión y revisar el formulario antes de guardar. El pulsador indica un lugar; el formulario aporta un relato.
5. **Explora dónde y cuándo.** Abre **Zonas** (`/zonas`) y observa el plano esquemático, el mapa por franjas y sus tablas. Cambia filtros y compara identificadores y recuentos. Una frecuencia alta puede orientar una observación en el centro; no mide gravedad.
6. **Añade contexto escolar.** En **Aules** (`/panel/aules`) selecciona un grupo y fechas que incluyan la carga de la demo. Identifica los datos de instantáneas, asistencia, conducta y cobertura. La pantalla consulta la base de Convive; la prueba no necesita Moodle.
7. **Revisa accesibilidad y evidencias.** Reduce la ventana y recorre un formulario con Tab y Mayús+Tab, observa cómo se anuncia una validación si usas lector de pantalla y compara plano y tabla. Los [resultados históricos](documentacion/evaluacion-de-accesibilidad.md) explican qué se automatizó; E3 es anterior a la versión final.

## Si el backend no está disponible

Abre el [simulador independiente](simulator/README.md) con la API falsa. Permite practicar el emparejamiento, los botones y la confirmación. Los estados de ayuda avanzan por tiempo en esa modalidad; no representan acciones reales ni se reflejan en el tablero. El [diagrama del recorrido](documentacion/simulador.md) permite explicar la integración aunque no se pueda mostrar en vivo.
