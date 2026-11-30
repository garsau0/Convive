<div class="dashboard-page zones-page space-y-8" x-data="{
    overflowing: { plan: false, heat: false },
    observer: null,
    init() {
        this.observer = new ResizeObserver(() => {
            for (const name of ['plan', 'heat']) {
                const scroller = this.$refs[name];
                this.overflowing[name] = !!scroller && scroller.scrollWidth > scroller.clientWidth;
            }
        });
        for (const scroller of [this.$refs.plan, this.$refs.heat]) {
            if (!scroller) continue;
            this.observer.observe(scroller);
            this.observer.observe(scroller.firstElementChild);
        }
    },
    destroy() { this.observer?.disconnect(); }
}">
    <header class="page-heading">
        <div class="page-heading-copy">
            <h1>Zonas</h1>
            <p>Concentración de avisos e incidencias por zona y hora.</p>
        </div>
    </header>

    <section aria-label="Filtros del mapa" class="chart-filters">
        <div class="grid gap-1">
            <label for="zone-from" class="font-bold">Desde</label>
            <input id="zone-from" type="date" wire:model.live.debounce.400ms="fromDate" @error('fromDate') aria-invalid="true" aria-describedby="zone-from-error" @enderror>
        </div>
        <div class="grid gap-1">
            <label for="zone-to" class="font-bold">Hasta</label>
            <input id="zone-to" type="date" wire:model.live.debounce.400ms="toDate" @error('toDate') aria-invalid="true" aria-describedby="zone-to-error" @enderror>
        </div>
        <div class="grid gap-1">
            <label for="zone-source" class="font-bold">Tipo de registro</label>
            <select id="zone-source" wire:model.live="source" @error('source') aria-invalid="true" aria-describedby="zone-source-error" @enderror>
                <option value="all">Todos</option>
                <option value="zone_alert">Pulsadores de zona</option>
                <option value="incident">Incidencias del profesorado</option>
            </select>
        </div>
    </section>
    <div role="status" aria-atomic="true">
        @error('fromDate') <p id="zone-from-error">Indica una fecha inicial válida.</p> @enderror
        @error('toDate') <p id="zone-to-error">La fecha final debe ser igual o posterior a la inicial.</p> @enderror
        @error('source') <p id="zone-source-error">Elige un tipo de registro disponible.</p> @enderror
    </div>

    <p class="chart-period">
        Periodo: <time datetime="{{ \Carbon\CarbonImmutable::parse($startLabel)->toDateString() }}"><span aria-hidden="true">{{ \Carbon\CarbonImmutable::parse($startLabel)->format('d/m/Y') }}</span><span class="sr-only">{{ \Carbon\CarbonImmutable::parse($startLabel)->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</span></time><span aria-hidden="true">–</span><span class="sr-only"> a </span><time datetime="{{ \Carbon\CarbonImmutable::parse($endLabel)->toDateString() }}"><span aria-hidden="true">{{ \Carbon\CarbonImmutable::parse($endLabel)->format('d/m/Y') }}</span><span class="sr-only">{{ \Carbon\CarbonImmutable::parse($endLabel)->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</span></time>
        · Horario de 08:00 a 15:00 · El color indica registros, no riesgo.
    </p>

    <a class="inline-flex min-h-11 items-center font-bold underline decoration-2 underline-offset-4" href="#zone-heat-heading">
        Saltar a la tabla de datos
    </a>

    <section aria-labelledby="zone-map-heading" class="chart-card">
        <h2 id="zone-map-heading" class="chart-title">Plano esquemático de demostración</h2>
        <p class="chart-description">Total del periodo en cada zona. Distribución orientativa; no representa medidas reales.</p>
        <p class="chart-description">La intensidad es relativa al mayor total por zona ({{ $zoneMax }} registros), no al máximo por hora de la tabla. No indica riesgo.</p>
        <x-chart.heat-legend :legend="$zoneHeatLegend" label="Leyenda del plano de zonas" />

        @if ($mapZones === [])
            <p class="chart-empty">No hay zonas para representar.</p>
        @else
            <div class="data-scroll" x-ref="plan" x-bind:tabindex="overflowing.plan ? '0' : null" role="region" aria-label="Plano de zonas">
                <svg class="zone-plan" role="img" aria-labelledby="zone-svg-title zone-svg-description" focusable="false"
                    viewBox="0 0 1120 {{ $mapLayout['height'] }}" xmlns="http://www.w3.org/2000/svg">
                    <title id="zone-svg-title">Plano esquemático de las zonas del centro</title>
                    <desc id="zone-svg-description">Cada zona muestra su número de registros en el periodo. Los mismos datos están en la tabla de abajo.</desc>
                    <g aria-hidden="true">
                        <rect class="zone-plan-building" x="24" y="24" width="1072" height="{{ $mapLayout['building_bottom'] - 12 }}" rx="16" />
                        @if ($mapLayout['has_outdoors'])
                            <rect class="zone-plan-yard" x="24" y="{{ $mapLayout['outdoor_y'] - 12 }}" width="1072" height="{{ max(150, $mapLayout['height'] - $mapLayout['outdoor_y'] - 4) }}" rx="16" />
                        @endif
                    </g>
                    @foreach ($mapZones as $zone)
                        @php($level = \App\Livewire\Zones\Overview::heatLevel($zone['totals']['total'], $zoneMax))
                        <g class="heatmap-{{ $level }}" aria-hidden="true">
                            <rect class="zone-plan-shape" x="{{ $zone['x'] + 4 }}" y="{{ $zone['y'] + 4 }}"
                                width="{{ $zone['width'] - 8 }}" height="{{ $zone['height'] - 8 }}" rx="12" />
                            <text class="zone-plan-name" x="{{ $zone['x'] + 20 }}" y="{{ $zone['y'] + 38 }}">{{ $zone['name'] }}</text>
                            {{-- En las zonas bajas (el pasillo) la cifra va a la derecha para no pisar el nombre --}}
                            @if ($zone['height'] < 120)
                                <text class="zone-plan-count" x="{{ $zone['x'] + $zone['width'] - 20 }}" y="{{ $zone['y'] + $zone['height'] / 2 + 12 }}" text-anchor="end">{{ $zone['totals']['total'] }} <tspan class="zone-plan-level">N{{ $level }}</tspan></text>
                            @else
                                <text class="zone-plan-count" x="{{ $zone['x'] + 20 }}" y="{{ $zone['y'] + $zone['height'] - 24 }}">{{ $zone['totals']['total'] }} <tspan class="zone-plan-level">N{{ $level }}</tspan></text>
                            @endif
                        </g>
                    @endforeach
                </svg>
            </div>
        @endif
    </section>

    <x-chart.bar-list
        title="Zonas con más registros"
        description="Pulsadores de zona e incidencias docentes del periodo, de más a menos."
        :rows="$zoneRanking"
        empty="No hay registros en este periodo." />

    <section aria-labelledby="zone-heat-heading" class="chart-card">
        <h2 id="zone-heat-heading" class="chart-title">Mapa de calor por franja horaria</h2>
        <p class="chart-description">Registros de cada zona en cada hora del periodo. La intensidad es relativa al máximo de la tabla ({{ $cellMax }}); no indica riesgo. Cada casilla muestra el recuento y su nivel.</p>

        <x-chart.heat-legend :legend="$heatLegend" label="Leyenda del mapa de calor" />

        <div class="data-scroll" x-ref="heat" x-bind:tabindex="overflowing.heat ? '0' : null" role="region" aria-label="Mapa de calor">
            <table class="heat-table">
                <caption class="sr-only">Registros por zona y franja horaria. Incluye todas las zonas; 0 es un recuento conocido.</caption>
                <thead>
                    <tr>
                        <th scope="col">Zona</th>
                        @foreach ($hours as $hour)
                            <th scope="col"><abbr title="De {{ sprintf('%02d:00', $hour) }} a {{ sprintf('%02d:00', $hour + 1) }}">{{ sprintf('%02d', $hour) }} h</abbr></th>
                        @endforeach
                        <th scope="col">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mapZones as $zone)
                        <tr wire:key="zone-heat-row-{{ $zone['id'] }}">
                            <th scope="row">{{ $zone['name'] }}</th>
                            @foreach ($hours as $hour)
                                @php($count = $zone['buckets'][$hour]['total'])
                                @php($level = \App\Livewire\Zones\Overview::heatLevel($count, $cellMax))
                                <td class="heat-cell heatmap-{{ $level }}"><span class="heat-count">{{ $count }}</span> <span class="heat-level">N{{ $level }}</span></td>
                            @endforeach
                            <td class="heat-total">{{ $zone['totals']['total'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($hours) + 2 }}">No hay zonas para mostrar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="chart-description">Pulsadores de zona e incidencias docentes con zona válida. No incluye las peticiones de la pulsera ni los avisos de testigos, que no tienen una hora comparable.</p>
    </section>

    @if (array_sum($outsideCounts) > 0)
        <details>
            <summary class="min-h-11 cursor-pointer font-bold">Registros sin zona válida o fuera de 08:00–15:00</summary>
            <ul class="list-disc pl-6">
                <li>Pulsadores de zona: {{ $outsideCounts['zone_alert'] }}.</li>
                <li>Incidencias docentes: {{ $outsideCounts['incident'] }}.</li>
            </ul>
            <p>No forman parte del mapa ni del total por zona.</p>
        </details>
    @endif
</div>
