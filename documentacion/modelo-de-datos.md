# Modelo de datos

Las migraciones `backend/database/migrations/` y modelos `backend/app/Models/` son la referencia. Datos de demostración son inventados; nombres, emociones, incidencias, actividad y perfiles de accesibilidad pueden ser sensibles en un centro real.

```mermaid
erDiagram
    USERS ||--o{ STUDENTS : tutoriza
    STUDENTS ||--o{ DEVICES : utiliza
    STUDENTS ||--o{ PAIRING_CODES : recibe
    STUDENTS ||--o{ CHECK_INS : comunica
    STUDENTS ||--o{ HELP_REQUESTS : solicita
    STUDENTS ||--o{ SCHEDULE_SLOTS : tiene
    STUDENTS ||--o{ LMS_ACTIVITY : registra
    STUDENTS ||--o{ INCIDENT_STUDENT : participa
    INCIDENTS ||--o{ INCIDENT_STUDENT : relaciona
    ZONES ||--o{ ZONE_ALERTS : recibe
    ZONES o|--o{ INCIDENTS : contextualiza
    WITNESS_REPORTS o|--o| INCIDENTS : convierte
    USERS ||--o{ INCIDENTS : registra
```

El diagrama omite relaciones secundarias: una persona puede ser de confianza de varios alumnos mediante `trusted_adults`, con posición única por alumno; peticiones y horarios pueden tener zona. `users` identifica profesionales; `students` contiene `display_name`, `group`, tutor, perfil JSON y avatar. No hay tabla autónoma de grupos o aulas: las aulas son zonas de tipo `classroom` y el grupo es texto.

En texto: un profesional puede tutorizar a varios alumnos; cada alumno puede tener varios dispositivos, códigos, registros emocionales, peticiones, franjas e instantáneas. Una incidencia tiene autor y puede relacionar a varios alumnos. Una zona puede recibir varios avisos, y un relato de testigo se puede convertir una sola vez en incidencia. Los resultados del motor de señales se calculan a partir de estos registros; no se ha encontrado una tabla de indicadores persistidos.

`devices` vincula alumno y token; `pairing_codes` contiene hash, caducidad y uso. `check_ins` registra emoción, momento y zona opcional. `help_requests` conserva nivel, origen, estados, profesionales y marcas temporales. `incidents` guarda autor, tipo, nota y fecha; `incident_student` distingue `affected` e `involved`. `witness_reports` guarda relato, momento, zona, revisión y conversión única opcional. `zone_alerts` registra estado, origen (`button` o `panel`), pulsaciones, fechas y responsable de atención, sin remitente. La agrupación incrementa un aviso existente y conserva su origen inicial, por lo que el recuento no permite reconstruir el origen de cada pulsación. No se añade una tabla separada para la API de demostración.

`schedule_slots` relaciona alumno, día, franja y zona; `lms_activity` almacena una instantánea diaria única con accesos, tareas y nota. `attendance_records`, `behavior_warnings` y `school_context_coverages` representan contexto y cobertura. `external_ids` vincula identificadores externos polimórficos; `ai_summaries` existe en esquema, no acredita generación operativa. Las migraciones incluyen claves foráneas, cascadas y nulificación según relación, índices y restricciones adicionales en PostgreSQL para fechas y justificación. No se ha identificado una política completa de retención o borrado por plazo.

Estados y valores: `backend/app/Enums/`; detalle funcional en [funcionalidades](funcionalidades.md) y [reglas](reglas-de-deteccion.md).
