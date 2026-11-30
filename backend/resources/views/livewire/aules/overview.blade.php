<div class="dashboard-page space-y-8">
    <header class="page-heading">
        <div class="page-heading-copy">
            <h1>Aules</h1>
            <p>Actividad académica, asistencia y convivencia.</p>
        </div>
    </header>

    <section wire:key="aules-filters" aria-label="Filtros del periodo y grupo" class="chart-filters">
        <div class="grid gap-1">
            <label for="aules-from" class="font-bold">Desde</label>
            <input id="aules-from" type="date" wire:model.blur.live="fromDate" @error('fromDate') aria-invalid="true" aria-describedby="aules-from-error" @enderror>
        </div>
        <div class="grid gap-1">
            <label for="aules-to" class="font-bold">Hasta</label>
            <input id="aules-to" type="date" wire:model.blur.live="toDate" @error('toDate') aria-invalid="true" aria-describedby="aules-to-error" @enderror>
        </div>
        <div class="grid gap-1">
            <label for="aules-group" class="font-bold">Grupo</label>
            <select id="aules-group" wire:model.live="selectedGroup" @error('selectedGroup') aria-invalid="true" aria-describedby="aules-group-error" @enderror>
                <option value="all">Todos los grupos</option>
                @foreach ($groups as $group)
                    <option value="{{ $group }}">{{ $group }}</option>
                @endforeach
            </select>
        </div>
    </section>
    <div wire:key="aules-filter-errors" role="status" aria-atomic="true">
        @error('fromDate') <p id="aules-from-error">{{ $message }}</p> @enderror
        @error('toDate') <p id="aules-to-error">{{ $message }}</p> @enderror
        @error('selectedGroup') <p id="aules-group-error">{{ $message }}</p> @enderror
        @unless ($filtersValid)
            <p>Corrige los filtros para ver los datos de Aules.</p>
        @endunless
    </div>

    @if ($filtersValid)
    <p class="border-2 border-[var(--border)] bg-[var(--surface)] p-4">
        <strong>Datos de demostración</strong> · Sin conexión con Aules.
        Periodo: {{ \Carbon\CarbonImmutable::parse($dateFrom)->format('d/m/Y') }}–{{ \Carbon\CarbonImmutable::parse($dateTo)->format('d/m/Y') }}.
    </p>

    <section aria-labelledby="aules-academic-heading" class="space-y-4">
        <h2 id="aules-academic-heading" class="text-2xl font-bold">Actividad académica</h2>
        <p>
            Se muestra el último registro disponible por alumno hasta
            {{ \Carbon\CarbonImmutable::parse($dateTo)->format('d/m/Y') }}.
            Las tareas son acumuladas; no se suman registros diarios.
        </p>
        <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="font-bold">Alumnado con datos</dt>
                <dd>{{ $snapshotMetrics['with_snapshot'] }} de {{ $snapshotMetrics['student_count'] }}</dd>
            </div>
            <div>
                <dt class="font-bold">Sin datos de actividad</dt>
                <dd>{{ $snapshotMetrics['without_snapshot'] }}</dd>
            </div>
            <div>
                <dt class="font-bold">Tareas entregadas / previstas</dt>
                <dd>
                    @if ($snapshotMetrics['assignment_submitted'] !== null && $snapshotMetrics['assignment_due'] !== null)
                        {{ $snapshotMetrics['assignment_submitted'] }} / {{ $snapshotMetrics['assignment_due'] }}
                        <span>(acumulado de {{ $snapshotMetrics['with_snapshot'] }} alumnos con datos)</span>
                    @else
                        Sin dato para todo el alumnado con registro
                    @endif
                </dd>
            </div>
            <div>
                <dt class="font-bold">Media de calificaciones disponibles</dt>
                <dd>
                    @if ($snapshotMetrics['average_grade'] !== null)
                        {{ number_format($snapshotMetrics['average_grade'], 1, ',', '.') }} %
                        ({{ $snapshotMetrics['grade_count'] }} alumnos con dato)
                    @else
                        Sin dato
                    @endif
                </dd>
            </div>
            <div>
                <dt class="font-bold">Último registro disponible</dt>
                <dd>{{ $snapshotMetrics['latest_day'] ? \Carbon\CarbonImmutable::parse($snapshotMetrics['latest_day'])->format('d/m/Y') : 'Sin dato' }}</dd>
            </div>
        </dl>

        @if ($taskRows !== [])
            <x-chart.bar-list
                title="Tareas entregadas"
                description="Acumulado del alumnado con datos de Aules."
                :rows="$taskRows"
                :max="$snapshotMetrics['assignment_due']" />
        @endif

        @if ($snapshotMetrics['by_group'] !== [])
            <details>
                <summary class="min-h-11 cursor-pointer font-bold">Ver cobertura de actividad por grupo</summary>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[34rem] border-collapse text-left">
                        <caption class="p-3 text-left font-bold">Alumnado con y sin registro de actividad</caption>
                        <thead><tr>
                            <th class="border-2 border-[var(--border)] p-2" scope="col">Grupo</th>
                            <th class="border-2 border-[var(--border)] p-2" scope="col">Alumnado</th>
                            <th class="border-2 border-[var(--border)] p-2" scope="col">Con datos</th>
                            <th class="border-2 border-[var(--border)] p-2" scope="col">Sin datos</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($snapshotMetrics['by_group'] as $row)
                                <tr>
                                    <th class="border-2 border-[var(--border)] p-2" scope="row">{{ $row['group'] }}</th>
                                    <td class="border-2 border-[var(--border)] p-2">{{ $row['visible'] }}</td>
                                    <td class="border-2 border-[var(--border)] p-2">{{ $row['with_snapshot'] }}</td>
                                    <td class="border-2 border-[var(--border)] p-2">{{ $row['without_snapshot'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </section>

    @php
        $availabilityLabel = match ($context['availability'] ?? 'unavailable') {
            'available' => 'completa para el periodo',
            'partial' => 'parcial',
            default => 'no disponible',
        };
    @endphp

    <section aria-labelledby="aules-attendance-heading" class="space-y-4">
        <h2 id="aules-attendance-heading" class="text-2xl font-bold">Asistencia</h2>
        <p>
            Cobertura {{ $availabilityLabel }}.
            @if (! empty($context['synthetic']))
                Datos sintéticos de demostración.
            @else
                Procedencia de demostración no confirmada como sintética.
            @endif
        </p>
        @if (($context['availability'] ?? 'unavailable') === 'unavailable' || empty($context['totals']))
            <p class="bg-[var(--surface)] p-4">
                Sin datos suficientes de asistencia para este periodo. Esto no confirma que no haya faltas ni retrasos.
            </p>
        @else
            @php($totals = $context['totals'])
            <p>Faltas registradas: <strong>{{ $totals['absences'] ?? 'Sin dato' }}</strong>.</p>
            <x-chart.bar-list
                title="Faltas y retrasos del periodo"
                description="Recuento de registros encontrados."
                :rows="$attendanceRows" />
            @if (($context['availability'] ?? '') === 'partial')
                <p>Las cifras cuentan registros encontrados; la cobertura incompleta no permite concluir que el recuento sea total.</p>
            @endif
        @endif
    </section>

    <section aria-labelledby="aules-coexistence-heading" class="space-y-4">
        <h2 id="aules-coexistence-heading" class="text-2xl font-bold">Convivencia</h2>
        @if (($context['availability'] ?? 'unavailable') === 'unavailable' || empty($context['totals']))
            <p class="bg-[var(--surface)] p-4">
                Sin datos suficientes de amonestaciones para este periodo. Esto no confirma que no haya registros.
            </p>
        @else
            <p>
                Amonestaciones por comportamiento registradas:
                <strong>{{ $context['totals']['warnings'] ?? 'Sin dato' }}</strong>.
                Un registro no demuestra por sí solo un incidente probado.
            </p>
            @if (($context['availability'] ?? '') === 'partial')
                <p>La cobertura es parcial; el recuento puede no incluir todo el periodo.</p>
            @endif
            @if (! empty($context['by_category']))
                <x-chart.bar-list
                    title="Amonestaciones por categoría"
                    description="Recuento de registros del periodo."
                    :rows="$warningRows" />
            @endif
        @endif
    </section>

    <details>
        <summary class="min-h-11 cursor-pointer font-bold">Sobre estos datos</summary>
        <div class="mt-3 space-y-3">
            <p>Las fechas se interpretan según la zona horaria del centro. El filtro de periodo se aplica a faltas, retrasos y amonestaciones.</p>
            <p>La actividad académica muestra el último registro acumulado hasta la fecha final; no representa solo el periodo elegido.</p>
            <p>Estos datos aportan contexto al seguimiento; no determinan el nivel de atención.</p>
            @if (! empty($context['coverage']))
                <h3 class="font-bold">Periodos de cobertura conocidos</h3>
                <ul class="list-disc space-y-2 pl-6">
                    @foreach ($context['coverage'] as $coverage)
                        <li>
                            {{ \Carbon\CarbonImmutable::parse($coverage['from'])->format('d/m/Y') }}–{{ \Carbon\CarbonImmutable::parse($coverage['to'])->format('d/m/Y') }}:
                            {{ str_starts_with($coverage['description'] ?? '', 'attendance:') ? 'asistencia' : 'amonestaciones' }},
                            {{ ($coverage['status'] ?? '') === 'available' ? 'disponible' : (($coverage['status'] ?? '') === 'partial' ? 'parcial' : 'no disponible') }}.
                        </li>
                    @endforeach
                </ul>
            @else
                <p>No hay fechas de cobertura disponibles para asistencia y convivencia.</p>
            @endif
        </div>
    </details>
    @endif
</div>
