<div class="dashboard-page notice-board" x-data="{
    statusBusy: false,
    actionError: '',
    async changeStatus(event, id, status) {
        if (this.statusBusy) return;
        const control = event.currentTarget;
        const hadFocus = document.activeElement === control;
        const row = control.closest('li');
        const next = row?.nextElementSibling;
        const previous = row?.previousElementSibling;
        this.statusBusy = true;
        this.actionError = '';
        $wire.feedback = '';
        try {
            await $wire.setStatus(id, status);
            this.$nextTick(() => {
                if (!hadFocus || !document.hasFocus() || (document.activeElement !== document.body && document.activeElement !== control)) return;
                if (control.isConnected && control.getClientRects().length && !control.disabled) return;
                for (const destination of [next?.querySelector('h3'), previous?.querySelector('h3'), this.$el.querySelector('#witness-list-heading')]) {
                    if (!destination?.isConnected || destination.closest('[hidden], [inert], [aria-hidden=true]') || !destination.getClientRects().length || getComputedStyle(destination).visibility !== 'visible') continue;
                    destination.focus();
                    if (document.activeElement === destination) break;
                }
            });
        } catch (error) {
            this.actionError = 'No se ha podido confirmar el cambio. Revisa la lista.';
        } finally {
            this.statusBusy = false;
        }
    }
}">
    <header class="page-heading">
        <div class="page-heading-copy">
            <h1>Testigos</h1>
            <p>Comunicaciones anónimas recibidas.</p>
        </div>
    </header>

    <div role="status" aria-atomic="true"><p class="border-2 border-[var(--border)] bg-[var(--surface)] px-4 py-3" x-show="$wire.feedback" x-text="$wire.feedback" x-cloak></p></div>
    <p role="alert" aria-atomic="true" x-text="actionError"></p>
    <p role="status" aria-atomic="true" x-text="statusBusy ? 'Actualizando comunicación…' : ''"></p>

    <section aria-labelledby="witness-status-heading" class="space-y-4">
        <h2 id="witness-status-heading" class="sr-only">Estado de las comunicaciones</h2>
        <p>Sin verificar. Revisar no confirma el relato.</p>
        <div class="flex flex-wrap gap-3">
            @foreach ($statuses as $status => $statusLabel)
                <button
                    class="notice-button {{ $statusFilter === $status ? 'notice-button-primary' : 'notice-button-secondary' }}"
                    type="button"
                    wire:click="$set('statusFilter', '{{ $status }}')"
                    aria-pressed="{{ $statusFilter === $status ? 'true' : 'false' }}"
                >
                    {{ $statusLabel }} <span>({{ $statusCounts[$status] ?? 0 }})</span>
                </button>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="witness-list-heading" class="space-y-4">
        <h2 id="witness-list-heading" tabindex="-1" class="text-2xl font-bold">
            @switch($statusFilter)
                @case('converted')
                    Comunicaciones con incidencia registrada
                    @break
                @case('reviewed')
                    Comunicaciones revisadas
                    @break
                @case('dismissed')
                    Comunicaciones descartadas
                    @break
                @default
                    Comunicaciones nuevas
            @endswitch
        </h2>

        @if ($reports->isEmpty())
            <p class="notice-empty">
                No hay comunicaciones en este estado.
            </p>
        @else
            <ul class="space-y-6">
                @foreach ($reports as $report)
                    <li wire:key="witness-report-{{ $report->id }}">
                        <article class="notice-card witness-card">
                            <div class="notice-card-main space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <h3 tabindex="-1" class="text-xl font-bold">Comunicación anónima</h3>
                                    <span class="notice-level">
                                        @if ($report->converted_incident_id)
                                            Incidencia registrada
                                        @else
                                        @switch($report->status->value)
                                            @case('reviewed')
                                                Revisado
                                                @break
                                            @case('dismissed')
                                                Descartado
                                                @break
                                            @default
                                                Pendiente
                                        @endswitch
                                        @endif
                                    </span>
                                </div>

                            <dl class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <dt class="font-bold">Zona</dt>
                                    <dd>{{ $report->zone?->name ?? 'Sin zona indicada' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-bold">Momento</dt>
                                    <dd>
                                        {{ $report->when_label ?: 'No indicado' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="font-bold">Fecha de recepción</dt>
                                    <dd><time datetime="{{ $report->created_at->toISOString() }}">{{ $report->created_at->timezone(config('app.school_timezone'))->format('d/m/Y H:i') }}</time></dd>
                                </div>
                                </dl>

                                <div class="border-t pt-4" style="border-color: var(--border-subtle)">
                                    <h4 class="font-bold">Relato original</h4>
                                    <p class="whitespace-pre-line">{{ $report->description ?: 'No se indicó un relato.' }}</p>
                                </div>

                                <p class="notice-meta">
                                    Comunicación anónima.
                                    @if ($report->reviewer)
                                        Revisado por {{ $report->reviewer->name }}.
                                    @endif
                                </p>

                            </div>
                            <div class="witness-actions">
                            @if (! $report->converted_incident_id && $report->status !== \App\Enums\WitnessReportStatus::Dismissed)
                                <div class="notice-card-action flex-wrap gap-3" x-data="{ busy: false, error: '' }"
                                    x-on:pageshow.window="if ($event.persisted) { busy = false; error = '' }">
                                    @if ($canAnalyzeWithAi)
                                        <button class="notice-button notice-button-primary" type="button"
                                            x-bind:aria-disabled="busy ? 'true' : 'false'"
                                            x-on:click="if (!busy) { busy = true; error = ''; $wire.feedback = ''; $wire.startConversion({{ $report->id }}, true).then(() => { if ($wire.feedback) busy = false }).catch(() => { busy = false; error = 'No se ha podido iniciar el análisis. Vuelve a intentarlo.' }) }">
                                            <x-lucide name="sparkles" class="mr-2" />
                                            Analizar con IA
                                        </button>
                                        <span role="status" aria-atomic="true" x-text="busy ? 'Preparando la apertura del análisis con IA…' : ''"></span>
                                        <span role="status" aria-atomic="true" x-text="error"></span>
                                    @endif
                                    <button class="notice-button notice-button-secondary" type="button" wire:click="startConversion({{ $report->id }})">
                                        Registrar incidencia manualmente
                                    </button>
                                </div>
                            @endif
                            @if ($report->status === \App\Enums\WitnessReportStatus::New)
                                <div class="notice-card-action flex-wrap gap-3">
                                    <button
                                        class="notice-button notice-button-secondary"
                                        type="button"
                                        x-bind:aria-disabled="statusBusy"
                                        x-on:click="changeStatus($event, {{ $report->id }}, 'reviewed')"
                                    >
                                        Marcar como revisado
                                    </button>
                                    <button
                                        class="notice-button notice-button-tertiary"
                                        type="button"
                                        x-bind:aria-disabled="statusBusy"
                                        x-on:click="changeStatus($event, {{ $report->id }}, 'dismissed')"
                                    >
                                        Descartar
                                    </button>
                                </div>
                            @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
