<x-layouts::app.sidebar title="Registrar incidencia">
    <div class="dashboard-page space-y-8">
        <header class="page-heading">
            <div class="page-heading-copy">
                <h1>Registrar incidencia</h1>
            </div>
        </header>

        <p class="notice-empty">
            Demostración · No se guarda ni se envía información.
        </p>

        <section aria-labelledby="navilens-zone-heading" class="space-y-2">
            <h2 id="navilens-zone-heading" class="text-2xl font-bold">Zona</h2>
            <p class="notice-location">
                <svg class="h-6 w-6 shrink-0 fill-none stroke-current stroke-2" aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                    <path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"></path>
                    <circle cx="12" cy="10" r="2.5"></circle>
                </svg>
                <span>{{ $zone->name }}</span>
            </p>
        </section>

        <section aria-labelledby="navilens-observation-heading" class="space-y-4">
            <div>
                <h2 id="navilens-observation-heading" class="text-2xl font-bold">
                    ¿Qué has observado?
                </h2>
                <p class="mt-2 max-w-prose">
                    Describe lo que has visto. No incluyas nombres ni datos reales.
                </p>
            </div>

            <label for="navilens-description" class="block font-bold">
                Descripción
            </label>
            <textarea
                id="navilens-description"
                class="block min-h-40 w-full resize-y"
                rows="5"
                aria-describedby="navilens-description-help"
                placeholder="Escribe aquí una observación..."
            ></textarea>
            <p id="navilens-description-help" class="notice-help">
                Esta descripción es solo una vista previa.
            </p>
        </section>

        <section aria-labelledby="navilens-voice-heading" class="space-y-3">
            <h2 id="navilens-voice-heading" class="text-2xl font-bold">
                Dictado
            </h2>
            <p class="notice-help">No disponible en esta demostración.</p>
        </section>

        <section aria-labelledby="navilens-preview-heading" class="space-y-4">
            <div>
                <h2 id="navilens-preview-heading" class="text-2xl font-bold">
                    Datos de la incidencia (vista previa)
                </h2>
            </div>

            <dl class="grid gap-x-8 gap-y-5 border-y-2 border-[var(--border)] py-5 sm:grid-cols-2">
                <div>
                    <dt class="font-bold">Tipo</dt>
                    <dd class="mt-1">Sin seleccionar</dd>
                </div>
                <div>
                    <dt class="font-bold">Momento</dt>
                    <dd class="mt-1">Sin seleccionar</dd>
                </div>
                <div>
                    <dt class="font-bold">Zona</dt>
                    <dd class="mt-1">{{ $zone->name }}</dd>
                </div>
                <div>
                    <dt class="font-bold">Descripción</dt>
                    <dd class="mt-1">Vista previa no disponible</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="font-bold">Alumnado implicado <span class="font-normal">(opcional)</span></dt>
                    <dd class="mt-1">No disponible</dd>
                </div>
            </dl>
        </section>
    </div>
</x-layouts::app.sidebar>
