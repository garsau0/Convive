<div class="dashboard-page student-profile">
    <p class="mb-5">
        <a class="inline-flex min-h-11 items-center font-bold underline decoration-2 underline-offset-4" href="{{ route('students.index') }}">
            <x-lucide name="arrow-left" class="mr-2" /> Volver a Alumnado
        </a>
    </p>

    @php($activeRules = collect($riskSignals->rules)->filter(fn ($rule) => $rule->status->value === 'active'))
    @php($signalTone = $riskSignals->level->value === 'priority' ? 'var(--attn-priority)' : ($riskSignals->level->value === 'watch' ? 'var(--attn-watch)' : ($riskSignals->coverage === 'adequate' ? 'var(--soft-ok)' : 'var(--pause)')))
    <header class="mb-8 border-b-2 pb-6" style="border-color: var(--border)">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div>
                <h1 class="text-3xl font-bold">{{ $student->display_name }}</h1>
                <p class="mt-2">{{ $student->group ?: 'Sin grupo' }}
                    @if ($student->tutor) · Tutor/a: {{ $student->tutor->name }} @endif
                </p>
                <p class="mt-2 font-bold">{{ $student->devices_count > 0 ? 'Con pulsera' : 'Sin pulsera' }}</p>
            </div>
            <dl id="student-attention-level" class="attention-badge attention-{{ $riskSignals->level->value }} rounded-2xl p-4" style="background: {{ $signalTone }}">
                <dt class="font-bold">Nivel de atención</dt>
                <dd class="text-xl font-bold">
                    @if ($riskSignals->level->value === 'priority')
                        Atención prioritaria
                    @elseif ($riskSignals->level->value === 'watch')
                        Requiere atención
                    @elseif ($riskSignals->coverage === 'adequate')
                        Sin señales detectadas
                    @else
                        Datos insuficientes
                    @endif
                </dd>
            </dl>
        </div>
    </header>

    <div x-data="{
        activeTab: 'summary',
        moveTab(event) {
            if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;

            const tabs = Array.from(event.currentTarget.querySelectorAll('[role=tab]'));
            const current = tabs.indexOf(event.target);
            if (current === -1) return;

            let next;
            switch (event.key) {
                case 'ArrowRight':
                    next = (current + 1) % tabs.length;
                    break;
                case 'ArrowLeft':
                    next = (current + tabs.length - 1) % tabs.length;
                    break;
                case 'Home':
                    next = 0;
                    break;
                case 'End':
                    next = tabs.length - 1;
                    break;
                default:
                    return;
            }

            event.preventDefault();
            tabs[next].focus();
        }
    }">
        <p id="student-tabs-help" class="sr-only">Usa las flechas izquierda y derecha para cambiar de pestaña. Pulsa Tab para entrar en su contenido.</p>
        <div class="mb-6 flex flex-wrap gap-2" role="tablist" aria-label="Secciones de la ficha"
            aria-describedby="student-tabs-help" x-on:keydown="moveTab($event)">
            @foreach ([
                'summary' => 'Resumen',
                'wellbeing' => 'Bienestar',
                'school-context' => 'Aules y asistencia',
                'history' => 'Historial',
                'incidents' => 'Incidencias',
            ] as $tab => $label)
                <button id="student-{{ $tab }}-tab" data-tab="{{ $tab }}" role="tab" type="button"
                    class="min-h-11 rounded-2xl px-4 py-2 font-bold aria-selected:underline aria-selected:decoration-2 aria-selected:underline-offset-4"
                    :class="activeTab === $el.dataset.tab ? 'bg-[var(--primary)] text-white' : 'bg-white'"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                    x-bind:aria-selected="activeTab === $el.dataset.tab" x-bind:tabindex="activeTab === $el.dataset.tab ? 0 : -1"
                    aria-controls="student-{{ $tab }}"
                    x-on:focus="activeTab = $el.dataset.tab"
                    x-on:click="$el.focus()">{{ $label }}</button>
            @endforeach
        </div>

        <section id="student-summary" class="mb-6 scroll-mt-6 rounded-2xl border-2 bg-white p-5 sm:p-6"
            style="border-color: var(--border)" aria-labelledby="student-summary-tab" aria-describedby="student-attention-level" role="tabpanel"
            tabindex="0" x-bind:hidden="activeTab !== 'summary'">
            <h2 id="summary-heading" class="mb-5 text-2xl font-bold">Resumen de atención</h2>
            <div class="attention-badge attention-{{ $riskSignals->level->value }} rounded-2xl p-4" style="background: {{ $signalTone }}">
                @if ($activeRules->isNotEmpty())
                    <h3 class="font-bold">Motivos principales</h3>
                    <ul class="mt-2 list-disc space-y-2 pl-6">
                        @foreach ($activeRules as $rule)
                            <li>{{ $rule->reason }}</li>
                        @endforeach
                    </ul>
                @elseif ($riskSignals->coverage !== 'adequate')
                    <p class="font-bold">Faltan datos para valorar algunas señales.</p>
                @else
                    <p class="font-bold">No hay motivos activos.</p>
                @endif
            </div>

            <dl class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-3">
                <div>
                    <dt class="font-bold">Peticiones de ayuda</dt>
                    <dd class="text-2xl font-bold">{{ $helpRequests->count() }}</dd>
                </div>
                <div>
                    <dt class="font-bold">Incidencias registradas</dt>
                    <dd class="text-2xl font-bold">{{ $incidents->count() }}</dd>
                </div>
                <div>
                    <dt class="font-bold">Respuestas de bienestar</dt>
                    @if ($student->devices_count > 0)
                        <dd class="text-2xl font-bold">{{ $checkIns->count() }}</dd>
                    @else
                        <dd>Sin pulsera; no hay registros de esta fuente.</dd>
                    @endif
                </div>
            </dl>
            <p class="mt-2 text-base">Peticiones y respuestas limitadas a 30 registros por tipo.</p>

            <details class="mt-6 border-t-2 pt-4" style="border-color: var(--border)">
                <summary class="min-h-11 cursor-pointer font-bold">Ver explicación y evidencias</summary>
                <div class="mt-3">
                    <p>{{ $riskSignals->explanation }}</p>
                    <p class="mt-2">
                        Cobertura:
                        {{ match ($riskSignals->coverage) { 'adequate' => 'suficiente', 'partial' => 'parcial', default => 'insuficiente' } }}.
                        Evaluación: {{ \Carbon\CarbonImmutable::parse($riskSignals->evaluatedAt)->timezone(config('app.school_timezone'))->format('d/m/Y H:i') }}.
                    </p>
                    <p class="mt-2">Estas señales orientan el seguimiento; no son un diagnóstico.</p>
                    @if ($activeRules->isNotEmpty())
                        <ul class="mt-4 list-disc space-y-3 pl-6">
                            @foreach ($activeRules as $rule)
                                <li>
                                    <p class="font-bold">{{ $rule->key }}</p>
                                    <p class="text-base">
                                        Periodo: {{ $rule->period['label'] }}.
                                        Evidencias registradas: {{ count($rule->evidence) }}.
                                        @if ($rule->academic)
                                            Contexto académico; no determina el nivel de atención.
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </details>
        </section>

        <section id="student-wellbeing" class="mb-6 scroll-mt-6 rounded-2xl border-2 bg-white p-5 sm:p-6"
            style="border-color: var(--border)" aria-labelledby="student-wellbeing-tab" role="tabpanel"
            tabindex="0" hidden x-bind:hidden="activeTab !== 'wellbeing'">
            <h2 id="wellbeing-heading" class="mb-5 text-2xl font-bold">Bienestar</h2>
            <div class="mt-4">
                <h3 class="mb-2 text-xl font-bold">Respuestas comunicadas</h3>
                <p class="mb-4">Periodo: {{ $periodFrom->format('d/m/Y') }}–{{ $periodTo->format('d/m/Y') }}.</p>
                @if ($student->devices_count === 0)
                    <p class="rounded-2xl border-2 p-5" style="border-color: var(--border); background: var(--pause)">Sin pulsera: no hay registros de bienestar de esta fuente.</p>
                @else
                    <x-chart.bar-list
                        class="mb-4"
                        title="Respuestas difíciles por semana"
                        description="Mal, Triste, Me he enfadado o Tengo miedo, sobre el total de respuestas de esa semana."
                        :rows="$weeklyRows"
                        empty="Sin respuestas en este periodo." />
                    <details>
                    <summary class="min-h-11 cursor-pointer font-bold">Ver todas las respuestas día a día</summary>
                    <p class="my-4">Una respuesta muestra lo que comunicó el alumno. «Sin registro» no confirma ausencia de una respuesta.</p>
                    <div class="overflow-x-auto rounded-2xl border-2 bg-white" style="border-color: var(--border)">
                        <table class="w-full min-w-[36rem] border-collapse text-left">
                            <caption class="p-3 text-left font-bold">Respuestas por día y momento en el periodo indicado.</caption>
                            <thead><tr class="border-y-2" style="border-color: var(--border)">
                                <th class="p-3" scope="col">Día</th>
                                @foreach ($matrix['moments'] as $momentLabel)
                                    <th class="p-3" scope="col">{{ $momentLabel }}</th>
                                @endforeach
                            </tr></thead>
                            <tbody>
                                @foreach ($matrix['days'] as $day)
                                    <tr class="border-b" style="border-color: var(--border)">
                                        <th class="p-3" scope="row">{{ $day['date']->format('d/m/Y') }}</th>
                                        @foreach ($matrix['moments'] as $moment => $momentLabel)
                                            <td class="p-3">
                                                @if ($day['values'][$moment] !== null)
                                                    Respuesta registrada: {{ $day['values'][$moment] }}
                                                @else
                                                    Sin registro
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    </details>
                @endif
            </div>
        </section>

        <section id="student-school-context" class="mb-6 scroll-mt-6 rounded-2xl border-2 bg-white p-5 sm:p-6"
            style="border-color: var(--border)" aria-labelledby="student-school-context-tab" role="tabpanel"
            tabindex="0" hidden x-bind:hidden="activeTab !== 'school-context'">
            <h2 id="school-context-heading" class="mb-5 text-2xl font-bold">Aules y asistencia</h2>
            <div class="mt-4 grid gap-8 lg:grid-cols-2">
                <div>
                    <h3 class="mb-3 text-xl font-bold">Actividad académica</h3>
                    @if (! $latestLmsActivity)
                        <p>Sin datos de Aules; no permite valorar la actividad.</p>
                    @else
                        <p class="mb-3">Datos de demostración. Las cifras de tareas son acumuladas y no se suman entre días.</p>
                        <p class="mb-3">Último registro: {{ $latestLmsActivity->day->format('d/m/Y') }}.</p>
                        <dl class="grid gap-3">
                            <div>
                                <dt class="font-bold">Último acceso</dt>
                                <dd>
                                    @if ($latestLmsActivity->last_access_at)
                                        <time datetime="{{ $latestLmsActivity->last_access_at->toIso8601String() }}">{{ $latestLmsActivity->last_access_at->timezone(config('app.school_timezone'))->format('d/m/Y H:i') }}</time>
                                    @else
                                        Sin dato
                                    @endif
                                </dd>
                            </div>
                            <div><dt class="font-bold">Tareas entregadas</dt><dd>{{ $latestLmsActivity->assignments_submitted ?? 'Sin dato' }}</dd></div>
                            <div><dt class="font-bold">Tareas previstas</dt><dd>{{ $latestLmsActivity->assignments_due ?? 'Sin dato' }}</dd></div>
                        </dl>
                        <details class="mt-4">
                            <summary class="min-h-11 cursor-pointer font-bold">Ver notas registradas</summary>
                            <div class="mt-3 overflow-x-auto rounded-2xl border-2 bg-white" style="border-color: var(--border)">
                                <table class="w-full min-w-[24rem] border-collapse text-left">
                                    <caption class="p-3 text-left">Notas guardadas por fecha.</caption>
                                    <thead><tr class="border-y-2" style="border-color: var(--border)"><th class="p-3" scope="col">Día</th><th class="p-3" scope="col">Nota</th></tr></thead>
                                    <tbody>
                                        @foreach ($lmsActivity as $activity)
                                            <tr class="border-b" style="border-color: var(--border)">
                                                <td class="p-3">{{ $activity->day->format('d/m/Y') }}</td>
                                                <td class="p-3">{{ $activity->grade_percent !== null ? $activity->grade_percent.' %' : 'Sin dato' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                </div>

                <div>
                    <h3 class="mb-3 text-xl font-bold">Asistencia</h3>
                    @if (! $schoolContext['summary'])
                        <p>Sin datos suficientes de asistencia.</p>
                    @else
                        @php($context = $schoolContext['summary'])
                        <p class="mb-3">Periodo: {{ $context['period']['from'] ?? $periodFrom->toDateString() }}–{{ $context['period']['to'] ?? $periodTo->toDateString() }}.</p>
                        <p class="mb-3">
                            @if (($context['availability'] ?? 'unavailable') === 'available')
                                Cobertura confirmada para todo el periodo.
                            @elseif (($context['availability'] ?? '') === 'partial')
                                Cobertura parcial; los datos pueden estar incompletos.
                            @else
                                Sin datos suficientes para valorar la asistencia.
                            @endif
                            @if (!empty($context['synthetic'])) · Datos de demostración. @endif
                        </p>
                        @if (($context['availability'] ?? 'unavailable') !== 'unavailable')
                            <dl class="grid gap-2">
                                <div><dt class="inline font-bold">Faltas: </dt><dd class="inline">{{ $context['counts']['absences'] ?? 'Sin dato' }}</dd></div>
                                <div><dt class="inline font-bold">Retrasos: </dt><dd class="inline">{{ $context['counts']['late_arrivals'] ?? 'Sin dato' }}</dd></div>
                                <div><dt class="inline font-bold">Justificadas: </dt><dd class="inline">{{ $context['counts']['excused'] ?? 'Sin dato' }}</dd></div>
                                <div><dt class="inline font-bold">Sin justificar: </dt><dd class="inline">{{ $context['counts']['unexcused'] ?? 'Sin dato' }}</dd></div>
                                <div><dt class="inline font-bold">Justificación desconocida: </dt><dd class="inline">{{ $context['counts']['unknown_justification'] ?? 'Sin dato' }}</dd></div>
                            </dl>
                        @endif
                    @endif
                    <p class="mt-4">La asistencia y las amonestaciones aportan contexto; no determinan el nivel de atención.</p>
                    @if ($schoolContext['summary'])
                        <h3 class="mt-6 mb-3 text-xl font-bold">Convivencia</h3>
                        <p>
                            @if (($schoolContext['summary']['availability'] ?? 'unavailable') === 'unavailable')
                                Sin datos suficientes de amonestaciones.
                            @else
                                {{ $schoolContext['summary']['counts']['warnings'] ?? 'Sin dato' }} amonestaciones registradas.
                            @endif
                        </p>
                    @endif
                </div>
            </div>
        </section>

        <section id="student-incidents" class="mb-6 scroll-mt-6"
            aria-labelledby="student-incidents-tab" role="tabpanel"
            tabindex="0" hidden x-bind:hidden="activeTab !== 'incidents'">
            <h2 class="mb-5 text-2xl font-bold">Incidencias</h2>
            <dl class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border-2 bg-white p-5" style="border-color: var(--border)"><dt class="font-bold">Total de incidencias</dt><dd class="text-2xl font-bold">{{ $incidents->count() }}</dd></div>
                <div class="rounded-2xl border-2 bg-white p-5" style="border-color: var(--border)"><dt class="font-bold">Profesorado</dt><dd class="text-2xl font-bold">{{ $incidents->where('witness_report_exists', false)->count() }}</dd></div>
                <div class="rounded-2xl border-2 bg-white p-5" style="border-color: var(--border)"><dt class="font-bold">Testigo anónimo</dt><dd class="text-2xl font-bold">{{ $incidents->where('witness_report_exists', true)->count() }}</dd></div>
            </dl>
            @if ($incidents->isEmpty())
                <p class="mt-6 rounded-2xl p-4" style="background: var(--pause)">No hay incidencias asociadas.</p>
            @else
                <ol class="mt-6 space-y-6">
                    @foreach ($incidents as $incident)
                        <li wire:key="student-incident-{{ $incident->id }}" class="rounded-2xl border-2 bg-white p-5 sm:p-6" style="border-color: var(--border)">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-xl font-bold">{{ match ($incident->type) { 'exclusion' => 'Exclusión', 'teasing' => 'Burlas', 'conflict' => 'Conflicto', default => 'Otra situación' } }}</h3>
                                <span class="notice-level">Origen: {{ $incident->witness_report_exists ? 'Testigo anónimo' : 'Profesorado' }}</span>
                            </div>
                            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div><dt class="font-bold">Fecha y hora</dt><dd><time datetime="{{ $incident->occurred_at->toIso8601String() }}">{{ $incident->occurred_at->timezone(config('app.school_timezone'))->format('d/m/Y H:i') }}</time></dd></div>
                                <div><dt class="font-bold">Zona</dt><dd>{{ $incident->zone?->name ?? 'Sin zona indicada' }}</dd></div>
                                @if (auth()->user()->isCoordinator() && $incident->reporter)
                                    <div><dt class="font-bold">Responsable del registro</dt><dd>{{ $incident->reporter->name }}</dd></div>
                                @endif
                            </dl>
                            <div class="mt-4 border-t pt-4" style="border-color: var(--border-subtle)">
                                <h4 class="font-bold">Descripción registrada</h4>
                                @if (mb_strlen($incident->note ?? '') > 300)
                                    <details class="incident-description-details mt-2">
                                        <summary class="min-h-11 cursor-pointer font-bold"><span class="description-expand">Ver descripción completa</span><span class="description-collapse">Contraer descripción</span></summary>
                                        <p class="whitespace-pre-line break-words">{{ $incident->note }}</p>
                                    </details>
                                @else
                                    <p class="whitespace-pre-line break-words">{{ $incident->note ?: 'Sin descripción' }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section id="student-history" class="mb-8 scroll-mt-6 rounded-2xl border-2 bg-white p-5 sm:p-6"
            style="border-color: var(--border)" aria-labelledby="student-history-tab" role="tabpanel"
            tabindex="0" hidden x-bind:hidden="activeTab !== 'history'">
            <h2 id="history-heading" class="mb-5 text-2xl font-bold">Historial</h2>
            <div class="mt-4">
                <p class="mb-4">Hasta 40 registros recientes.</p>
                @if ($timeline->isEmpty())
                    <p class="rounded-2xl p-4" style="background: var(--pause)">No hay registros disponibles.</p>
                @else
                    <ol class="ml-3 list-none border-l-2 p-0" style="border-color: var(--border)">
                        @foreach ($timeline as $entry)
                            <li wire:key="history-{{ $loop->index }}" class="relative mb-4 ml-5 rounded-2xl border-2 bg-white p-4" style="border-color: var(--border)">
                                <span class="absolute -left-[1.9rem] top-5 h-4 w-4 rounded-full border-2 bg-white" style="border-color: var(--primary)" aria-hidden="true"></span>
                                <h3 class="font-bold">{{ $entry['kind'] }}</h3>
                                 <p>@if ($entry['kind'] === '¿Cómo estoy?') Emoción: @endif{{ $entry['detail'] }}</p>
                                @if ($entry['place'])
                                    <p>{{ in_array($entry['kind'], ['Falta de asistencia', 'Retraso'], true) ? 'Fuente' : 'Zona o procedencia' }}: {{ $entry['place'] }}</p>
                                @endif
                                 <p><span class="sr-only">Fecha y hora: </span><time datetime="{{ $entry['date']->toIso8601String() }}"><span aria-hidden="true">{{ $entry['date']->timezone(config('app.school_timezone'))->format('d/m/Y H:i') }}</span><span class="sr-only">{{ $entry['date']->timezone(config('app.school_timezone'))->locale('es')->translatedFormat('j \d\e F \d\e Y, H:i') }}</span></time></p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    </div>
</div>
