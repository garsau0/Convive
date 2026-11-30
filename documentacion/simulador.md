# Pulsera y botón fijo: qué se simula

[Inicio](../README.md) · [Arranque del simulador](../simulator/README.md) · [API](api.md)

El concepto portátil busca que una persona pueda avisar sin desbloquear un teléfono, escribir o hablar bajo presión. Los botones tienen un orden fijo y referencias redundantes. En un dispositivo futuro, tres grupos de puntos y un anillo podrían distinguirse por tacto; aquí son **dibujos**, no relieve físico probado. El tamaño, la fuerza necesaria, el acceso con movilidad o destreza reducidas y el uso bajo estrés requieren prototipos y validación participativa.

![Flujo: pulsación en el simulador emparejado, registro en la API y atención por el profesorado en Avisos.](../recursos/diagramas/ayuda.svg)

## Asociación y gesto

Una persona adulta introduce el código de seis cifras asociado al alumno. `POST /api/v1/devices/pair` devuelve perfil y token de alumno; el navegador conserva token, perfil y preferencias en almacenamiento local. Normalmente el código se consume al usarlo y caduca tras siete días; solo se reutiliza si el registro se emitió como reutilizable y se activa la opción de demostración. No introduzcas códigos de un entorno ajeno en el simulador local.

| Botón | Datos transmitidos | Referencia en el concepto físico |
|---|---|---|
| **Bien** | Registro emocional `good`. | Celeste, pictograma, un punto y un pulso corto. |
| **Regular** | Registro emocional `okay`. | Amarillo, pictograma, dos puntos y dos pulsos cortos. |
| **Mal** | Registro emocional `bad`; su confirmación puede sugerir pedir ayuda. | Naranja oscuro, pictograma, tres puntos y un pulso largo. |
| **Necesito ayuda** | Solicitud `urgent`, origen `button`; se incluye la primera persona de confianza si está disponible. | Azul, pictograma, anillo y tres pulsos medios. |

Las emociones pasan por `POST /check-ins` y se acompañan de un momento aproximado según la hora local del navegador. Hay una limitación local de repeticiones (misma emoción en dos minutos o cinco envíos en diez minutos). Ayuda usa `POST /help-requests`. No elige zona ni nivel: Laravel puede deducir zona por horario. El destino sugerido no impide que otro profesional autorizado atienda. La API admite más niveles y emociones que estos botones.

## Atención, confirmación y errores

1. Si el simulador ya conoce una solicitud abierta, muestra su estado sin reenviar. Si recibe otra pulsación desde otro cliente, Laravel protege el registro concurrente y puede reutilizar la solicitud abierta.
2. El tablero **Avisos** muestra alumno, nivel, zona si existe y estado; el profesorado puede asumirlo con **Voy yo**. Quien atiende o coordinación registra el cierre mediante una nota. No se ha acreditado un canal externo de notificaciones.
3. El simulador sondea aproximadamente cada tres segundos mientras la solicitud esté abierta y muestra texto, luz simulada y patrones según estado. **Ya estoy bien** permite cancelar una solicitud abierta. La aceptación del servidor y la intervención física son confirmaciones diferentes.
4. Se anuncian problemas de validación, conexión o estado incierto. La cola local admite hasta 50 registros emocionales; se usa si ya se detectó que no había conexión y se reintenta al recuperarla. Un fallo de respuesta con estado incierto no se encola indiscriminadamente. **La ayuda urgente no se encola**. Si falla, el canal humano del centro sigue siendo imprescindible.

Los controles del simulador permiten probar tema, tamaño y vibración. En navegadores sin vibración se conserva la representación visual y el estado textual. Desvincular intenta revocar el token; si el servidor no responde, el navegador lo olvida localmente, lo cual no acredita su revocación remota.

## Pulsadores de zona

| Interfaz | Acceso y funcionamiento |
|---|---|
| **Pulsador independiente** (`/mando/zona.html`) | Sin cuenta ni clave manual. Carga el catálogo de Laravel, permite seleccionar zona en **Controles del simulador** y envía un aviso al pulsar **Avisar**. Puede iniciarse con `?zone=patio-pista-trasera`; si el código falta o no existe, elige el patio trasero si está disponible, o la primera zona del catálogo. Se sirve con el proxy Node o como copia estática de Laravel. |
| **Simulador integrado** (`/panel/avisos-zona/simulador`) | Sesión iniciada y correo verificado; roles docente y coordinación, comprobados al abrir y al pulsar. Trabaja por Livewire sobre zonas existentes, con diez pulsaciones por minuto y cuenta. Usa origen `panel` para nuevos avisos y funciona aunque se desactive la API de demostración. |

Con Laravel ambos registran avisos reales **en la base de demostración**; no son dispositivos físicos. El cliente independiente suprime otro envío mientras espera respuesta y repeticiones de la misma zona en los tres segundos tras un envío confirmado. El servidor agrupa pulsaciones en un aviso pendiente o en camino si la última fue hace como máximo 120 segundos; suma pulsaciones en lugar de crear otra tarjeta. El bloqueo de zona protege la agrupación concurrente. El equipo recibe lugar y recuento, sin identidad de quien pulsa el botón. Para describir lo observado existe el [formulario de testigo](funcionalidades.md).

Con Node sin proxy, el botón utiliza un catálogo incorporado y una API falsa en memoria: confirma **Aviso simulado** y no avisa al profesorado. Si el proxy está configurado pero falla Laravel, no conmuta automáticamente al modo falso. Sin catálogo el botón queda indisponible; si falla un envío, la interfaz no garantiza que el servidor lo haya recibido. Consulte [contratos, límites y alcance del modo de demostración](api.md#api-de-demostración-de-zona).

## Alcance

El prototipo demuestra una interfaz y, en modo conectado, una integración API con Laravel. Sin proxy, el servidor local simula la API y hace avanzar estados por tiempo. No existen electrónica, firmware o pruebas físicas acreditadas. Una integración real tendría que definir asociación y revocación, prevención de pulsaciones accidentales, tolerancia a fallos, mantenimiento y alternativas para quien no pueda usar la pulsera.

Fuentes: [`simulator/js/`](../simulator/js/), [servidor Node](../simulator/dev/server.js), [rutas API](../backend/routes/api.php), [casos de uso del backend](../backend/app/Models/) y [Avisos](../backend/app/Livewire/HelpRequests/Board.php).
