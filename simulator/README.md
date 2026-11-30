# Simulador de la pulsera y el botón de zona

La pulsera web ofrece **Bien**, **Regular**, **Mal** y **Necesito ayuda**. El botón fijo se abre en `zona.html`. Para ver qué envían y cómo llegan a Convive, consulta la [guía del dispositivo](../documentacion/simulador.md).

## Modo independiente

Con Node 20 o superior, desde la raíz:

```bash
cd simulator
npm run dev
```

Abre `http://127.0.0.1:5173/mando/` y elige **Usar el código de prueba**. No hay dependencias de npm que instalar. La API de este modo es falsa y guarda los datos en memoria: al consultar la ayuda muestra el avance programado a los 5, 10 y 40 segundos. El pulsador está en `http://127.0.0.1:5173/mando/zona.html`; usa el catálogo local y una clave interna exclusiva de la API falsa. Ninguno de los dos comunica datos al tablero.

## Modo conectado a Laravel

Usa la [instalación local](../INSTALACION.md) para servir el simulador en Compose o con `API_PROXY_TARGET` en el servidor Node. La pulsera usa `/api/v1` y el pulsador independiente usa `GET` y `POST /mando/zone-alerts` a través del proxy, sin pedir clave al usuario. Ambos se abren en el puerto del simulador (5174 en la guía). [`scripts/build-mando.sh`](../scripts/build-mando.sh) ofrece la opción de servir una copia estática desde Laravel en `/mando/` y `/mando/zona.html`; los archivos generados no se distribuyen. El [simulador integrado de zona](../documentacion/simulador.md#pulsadores-de-zona) se abre en el origen de Laravel y requiere sesión. Evita incorporar códigos de emparejamiento operativos en enlaces o capturas.

## Código y pruebas

`index.html` y `zona.html` son las interfaces; `css/` incluye los estilos; `js/` implementa cliente API, estados, almacenamiento, perfiles, cola, representación táctil y vibración. `dev/server.js` ofrece el servidor local, los datos falsos o el proxy. `npm test` ejecuta con `node --test` las pruebas de `test/`; no acredita la experiencia con tecnologías de asistencia ni con un dispositivo físico.

## Atribuciones

Pictogramas: Sergio Palao. Origen: [ARASAAC](https://arasaac.org/). Titular: Gobierno de Aragón (España). Licencia CC BY-NC-SA según la atribución del proyecto. La fuente Atkinson Hyperlegible incluye la [SIL Open Font License](assets/fonts/OFL.txt). Véase [créditos y licencias](../README.md#créditos-y-licencias).
