# Arquitectura

Laravel aloja la web y la API en una aplicación. Blade genera HTML en el servidor, Livewire intercambia datos y actualiza partes de las páginas sin construir un frontend separado, Flux reutiliza controles y Alpine.js gestiona interacciones locales. Los casos de uso están junto a los modelos; servicios calculan señales y preparan relatos. PostgreSQL almacena los datos. El simulador es una web separada. El dictado se ejecuta en el navegador.

![Simuladores, equipo educativo y testigos envían datos a Laravel, que los valida y consulta PostgreSQL.](../recursos/diagramas/arquitectura.svg)

| Carpeta | Responsabilidad |
|---|---|
| [`backend/routes/`](../backend/routes/) | Entradas web, ajustes y API versionada. Fortify autentica profesionales con sesión; Sanctum autoriza los tokens de alumno. |
| [`backend/app/`](../backend/app/) | Componentes Livewire, controladores, políticas, modelos, casos de uso y servicios. |
| [`backend/resources/`](../backend/resources/) | Plantillas, estilos, comportamiento de interfaz y worker de dictado compilados con Vite Plus. |
| [`backend/database/`](../backend/database/) | Migraciones, fábricas y seeders. [Relaciones principales](modelo-de-datos.md). |
| [`simulator/`](../simulator/) | HTML, módulos JavaScript, servidor local con API falsa o proxy y pruebas Node. |
| [`pruebas-e2e/`](../pruebas-e2e/) · [`backend/tests/`](../backend/tests/) | Instrumento Playwright/axe y pruebas PHP. [Reproducción](pruebas.md). |

## Contexto

```mermaid
flowchart LR
    Alumno[Alumnado] --> Simulador[Simulador de pulsera]
    Pulsador[Pulsador independiente de zona] --> Sistema
    Testigo[Testigo] --> Web[Web Convive]
    Profesorado[Profesorado y coordinación] -->|Avisos, seguimiento y simulador integrado| Web
    Simulador --> Sistema[Backend Convive]
    Web --> Sistema
    Sistema -. interpretación opcional de relatos .-> Proveedor[OpenRouter]
```

La comunicación de testigo y el aviso de zona son canales distintos. El proveedor solo participa si se solicita y está configurado para demo.

## Componentes

```mermaid
flowchart LR
    Navegador[Navegador: Blade, Livewire y Alpine] --> Web[Rutas web y políticas]
    Simulador[Pulsera HTML y JavaScript] --> API[API v1: token Sanctum]
    Pulsador[Pulsador HTML y JavaScript] --> Demo[API pública de demostración]
    Navegador --> Worker[Worker local Whisper WASM]
    Web --> Logica[Casos de uso y servicios]
    API --> Logica
    Demo --> Logica
    Logica --> Datos[(PostgreSQL)]
    Logica -. relato preparado .-> IA[OpenRouter opcional]
```

## Despliegue

```mermaid
flowchart LR
    Cliente[Navegador] --> Proxy[Proxy HTTPS externo opcional]
    Proxy --> App[Contenedor Laravel Sail]
    Proxy --> Sim[Contenedor simulador Node]
    Sim --> App
    App --> BD[(Volumen PostgreSQL)]
    App -. opcional .-> IA[Servicio externo de IA]
    Cliente -. descarga inicial .-> Modelo[Recursos del modelo de voz]
```

El proxy HTTPS no está definido en Compose. El simulador en Compose usa un proxy **interno de desarrollo** hacia `laravel.test`; el proceso Node independiente usa API falsa por defecto. Compose monta fuentes y volumen persistente. No se requiere infraestructura distribuida para el MVP. [Instalación](../INSTALACION.md) · [Despliegue histórico](despliegue.md) · [Versiones](tecnologias.md).

La vista Aules lee instantáneas, asistencia, conducta y cobertura en PostgreSQL. [`infra/moodle/`](../infra/moodle/README.md) contiene un Moodle local de experimentación. No se encontró en `backend/app/` un conector de importación activo ni una tarea de sincronización en [`routes/console.php`](../backend/routes/console.php).

El pulsador independiente puede usar el proxy Node hacia `/mando/zone-alerts` o servirse directamente desde el origen de Laravel. El simulador integrado en `/panel/avisos-zona/simulador` invoca el caso de uso vía Livewire con permisos de docente o coordinación. Ambos caminos desembocan en el mismo agrupamiento de `ZoneAlert`; la API `/api/v1/zone-alerts` con clave por zona es una tercera vía de entrada. Consulta [contratos](api.md) y [límites del modo público](seguridad.md).

## Petición de ayuda

```mermaid
sequenceDiagram
    actor Alumno as Alumno
    participant Sim as Simulador
    participant API as API Laravel
    participant BD as PostgreSQL
    participant Docente as Profesorado
    Alumno->>Sim: Pulsa Necesito ayuda
    Sim->>API: Solicita ayuda con token
    API->>BD: Crea o reutiliza petición abierta
    Docente->>API: Consulta panel y asume atención
    API->>BD: Actualiza estado
    Sim->>API: Consulta estado
    API-->>Sim: Estado actual
```

## Incidencia asistida

```mermaid
sequenceDiagram
    actor Docente as Profesional
    participant Web as Formulario
    participant Backend as Laravel
    participant IA as OpenRouter
    participant BD as PostgreSQL
    Docente->>Web: Escribe o dicta relato
    Web->>Backend: Solicita interpretación opcional
    Backend->>Backend: Sustituye nombres reconocidos y prepara contexto
    Backend->>IA: Relato preparado y contexto
    IA-->>Backend: Propuesta estructurada
    Backend-->>Web: Propuesta validada
    Docente->>Web: Revisa y guarda
    Web->>Backend: Confirma el registro
    Backend->>BD: Guarda la incidencia revisada
```

Laravel concentra acceso a base de datos, validación y persistencia.

## Dictado

```mermaid
sequenceDiagram
    actor Persona as Persona usuaria
    participant Navegador as Navegador
    participant Worker as Worker local
    participant Modelo as Descarga del modelo
    Persona->>Navegador: Autoriza y graba
    Navegador->>Navegador: Convierte audio a mono de 16 kHz
    Navegador->>Worker: Transfiere muestras
    Worker->>Modelo: Descarga inicial si es necesaria
    Worker->>Worker: Transcribe localmente
    Worker-->>Navegador: Texto
    Persona->>Navegador: Revisa y decide enviar
```

## Comunicación de testigo

```mermaid
sequenceDiagram
    actor Testigo as Testigo
    participant Web as Formulario público
    participant Backend as Laravel
    participant BD as PostgreSQL
    actor Coord as Coordinación
    Testigo->>Web: Escribe o dicta y envía
    Web->>Backend: Relato, zona y momento opcionales
    Backend->>BD: Guarda comunicación nueva
    Coord->>Backend: Revisa, descarta o inicia conversión
    Backend->>BD: Actualiza estado o registra incidencia revisada
```

Las decisiones observables favorecen separación y despliegue asequible, pero no demuestran escalabilidad ni disponibilidad. Fuentes: `backend/routes/`, `backend/app/Livewire/`, `backend/app/Models/`, `backend/compose.yaml`, `simulator/dev/server.js`.
