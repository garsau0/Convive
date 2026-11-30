<div class="dashboard-page students-page"
    x-data="{
        pageMessage: '',
        pageBusy: false,
        async changePage(page, control) {
            if (this.pageBusy) return;
            this.pageBusy = true;
            const previousPage = this.$refs.pageData.dataset.page;
            let moved = false;
            const trackFocus = event => { if (event.target !== control && event.target !== document.body) moved = true; };
            document.addEventListener('focusin', trackFocus);
            try {
                await this.$wire.setPage(page);
                await this.$nextTick();
                const data = this.$refs.pageData.dataset;
                if (data.page === previousPage || Number(data.page) !== page) return;
                this.pageMessage = 'Página ' + data.page + ' de ' + data.pages + '.';
                if (!moved && document.hasFocus() && (document.activeElement === control || document.activeElement === document.body)) {
                    const destination = this.$el.querySelector('[data-student-link]') ?? this.$refs.search;
                    destination.focus();
                    destination.scrollIntoView({ block: 'nearest' });
                }
            } catch (error) {
                this.pageMessage = 'No se ha podido cambiar de página. Inténtalo de nuevo.';
            } finally {
                document.removeEventListener('focusin', trackFocus);
                this.pageBusy = false;
            }
        },
        init() {
            let focusedLinkId;

            this.$wire.$hook('morph', () => {
                const focused = document.activeElement;
                focusedLinkId = this.$el.contains(focused) && focused.matches('[data-student-link]')
                    ? focused.id
                    : null;
            });

            this.$wire.$hook('morphed', () => {
                if (!focusedLinkId || !document.hasFocus() || document.activeElement !== document.body) return;

                const link = document.getElementById(focusedLinkId);
                (link ?? this.$refs.search).focus();
            });
        }
    }">
    <header class="mb-8 flex flex-col gap-3 border-b-2 pb-6" style="border-color: var(--border)">
        <h1 class="text-3xl font-bold">Alumnado</h1>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'alumno' : 'alumnos' }}</p>
        <p class="sr-only" role="status" aria-atomic="true">
            @if ($rows->total() === 0)
                No se han encontrado alumnos.
            @else
                {{ $rows->total() }} {{ $rows->total() === 1 ? 'alumno encontrado' : 'alumnos encontrados' }}.
            @endif
            @if ($search !== '') Búsqueda: {{ $search }}. @endif
            @if ($group !== '') Grupo: {{ $group }}. @endif
            @if ($wristband !== '') Pulsera: {{ $wristband === 'with' ? 'con pulsera' : 'sin pulsera' }}. @endif
            @if ($attention !== '') Nivel: {{ ['priority' => 'atención prioritaria', 'watch' => 'requiere atención', 'none' => 'sin señales detectadas'][$attention] ?? $attention }}. @endif
            @if ($signalType !== '') Motivo: {{ $signalLabels[$signalType] ?? $signalType }}. @endif
        </p>
    </header>

    <section aria-label="Buscar, filtrar y ordenar alumnado" class="mb-8 rounded-2xl border-2 bg-white p-4 sm:p-5" style="border-color: var(--border)" x-on:input="pageMessage = ''" x-on:change="pageMessage = ''">
        <div class="student-filters grid min-w-0 grid-cols-1 gap-4">
            <div class="col-span-full grid min-w-0 gap-2">
                <label for="student-search" class="font-bold">Buscar alumno</label>
                <input class="w-full min-w-0 rounded-xl" id="student-search" x-ref="search" type="search" wire:model.live.debounce.300ms="search" autocomplete="off">
            </div>
            <div class="grid min-w-0 gap-2">
                <label for="student-group" class="font-bold">Grupo</label>
                <select class="w-full min-w-0 rounded-xl" id="student-group" wire:model.live="group">
                    <option value="">Todos los grupos</option>
                    @foreach ($groups as $groupOption)
                        <option value="{{ $groupOption }}">{{ $groupOption ?: 'Sin grupo' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid min-w-0 gap-2">
                <label for="student-wristband" class="font-bold">Pulsera</label>
                <select class="w-full min-w-0 rounded-xl" id="student-wristband" wire:model.live="wristband">
                    <option value="">Con o sin pulsera</option>
                    <option value="with">Con pulsera</option>
                    <option value="without">Sin pulsera</option>
                </select>
            </div>
            <div class="grid min-w-0 gap-2">
                <label for="student-attention" class="font-bold">Nivel de atención</label>
                <select class="w-full min-w-0 rounded-xl" id="student-attention" wire:model.live="attention">
                    <option value="">Todos los niveles</option>
                    <option value="priority">Atención prioritaria</option>
                    <option value="watch">Requiere atención</option>
                    <option value="none">Sin señales detectadas</option>
                </select>
            </div>
            <div class="grid min-w-0 gap-2">
                <label for="student-sort" class="font-bold">Ordenar alumnado</label>
                <select class="w-full min-w-0 rounded-xl" id="student-sort"
                    x-on:change="
                        const [sort, direction] = $event.target.value.split(':');
                        $wire.$set('sort', sort, false);
                        $wire.$set('direction', direction);
                    ">
                    <option value="attention:asc" @selected($sort === 'attention' && $direction === 'asc')>Atención · prioritaria primero</option>
                    <option value="attention:desc" @selected($sort === 'attention' && $direction === 'desc')>Atención · sin señales primero</option>
                    <option value="name:asc" @selected($sort === 'name' && $direction === 'asc')>Nombre · A–Z</option>
                    <option value="name:desc" @selected($sort === 'name' && $direction === 'desc')>Nombre · Z–A</option>
                    <option value="group:asc" @selected($sort === 'group' && $direction === 'asc')>Grupo · A–Z</option>
                    <option value="group:desc" @selected($sort === 'group' && $direction === 'desc')>Grupo · Z–A</option>
                </select>
            </div>
            <div class="col-span-full min-w-0" x-data="{ expanded: false }">
                <button type="button" class="inline-flex min-h-11 cursor-pointer items-center font-bold underline decoration-2 underline-offset-4"
                    aria-expanded="false" x-bind:aria-expanded="expanded" aria-controls="student-extra-filters"
                    x-on:click="
                        if (expanded && $refs.extraFilters.contains(document.activeElement)) $el.focus();
                        expanded = !expanded;
                    " wire:ignore.self>Más filtros</button>
                <div id="student-extra-filters" x-ref="extraFilters" hidden x-bind:hidden="!expanded" wire:ignore.self>
                    <div class="mt-3 grid min-w-0 gap-2 sm:max-w-md">
                        <label for="student-signal" class="font-bold">Motivo observado</label>
                        <select class="w-full min-w-0 rounded-xl" id="student-signal" wire:model.live="signalType">
                            <option value="">Todos los motivos</option>
                            @foreach ($signalLabels as $rule => $label)
                                <option value="{{ $rule }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section aria-labelledby="student-list-heading">
        <span x-ref="pageData" data-page="{{ $rows->currentPage() }}" data-pages="{{ $rows->lastPage() }}" hidden></span>
        <p class="sr-only" role="status" aria-atomic="true" x-text="pageMessage"></p>
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-3">
            <h2 id="student-list-heading" class="text-2xl font-bold">Alumnos</h2>
        </div>
        @if ($rows->isEmpty())
            <p class="rounded-2xl border-2 bg-white p-6" style="border-color: var(--border)">No hay alumnos con estos filtros.</p>
        @else
            <div
                class="data-scroll student-table-scroll"
                role="region"
                aria-labelledby="student-list-heading"
                x-data="{
                    overflowing: false,
                    observer: null,
                    init() {
                        const scroller = this.$el;
                        this.observer = new ResizeObserver(() => {
                            this.overflowing = scroller.scrollWidth > scroller.clientWidth;
                        });
                        this.observer.observe(scroller);
                        this.observer.observe(scroller.querySelector('table'));
                    },
                    destroy() { this.observer?.disconnect(); }
                }"
                x-bind:tabindex="overflowing ? '0' : null"
            >
                <table class="student-table w-full border-separate border-spacing-y-2 text-left">
                    <caption class="sr-only">Alumnado, nivel y motivos de atención disponibles</caption>
                    <thead>
                        <tr>
                            <th class="text-left" scope="col">Alumno</th>
                            <th class="text-left" scope="col">Nivel de atención</th>
                            <th class="text-left" scope="col">Motivo principal</th>
                            <th class="w-px text-left" scope="col"><span class="sr-only">Acceso a la ficha</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($student = $row['student'])
                            @php($rowId = 'student-'.$student->id)
                            @php($signals = $row['signals'])
                            @php($activeRules = collect($signals->rules)->filter(fn ($rule) => $rule->status->value === 'active'))
                            @php($attentionTone = $signals->level->value === 'priority' ? 'var(--attn-priority)' : ($signals->level->value === 'watch' ? 'var(--attn-watch)' : ($signals->coverage === 'adequate' ? 'var(--soft-ok)' : 'var(--pause)')))
                            <tr wire:key="{{ $rowId }}">
                                <th class="border-y border-l text-left align-middle first:rounded-l-2xl" style="border-color: var(--border-subtle); background: var(--surface)" scope="row">
                                    <span class="block font-bold">{{ $student->display_name }}</span>
                                    <span id="{{ $rowId }}-context" class="mt-1 block text-base">{{ $student->group ?: 'Sin grupo' }} · {{ $student->devices_count > 0 ? 'Con pulsera' : 'Sin pulsera' }}</span>
                                </th>
                                <td class="border-y align-middle" style="border-color: var(--border-subtle); background: var(--surface)">
                                    <span id="{{ $rowId }}-attention" class="attention-badge attention-{{ $signals->level->value }} inline-block min-h-8 max-w-full rounded-lg px-2 py-1 text-base font-bold" style="background: {{ $attentionTone }}">
                                        @if ($signals->level->value === 'priority')
                                            Atención prioritaria
                                        @elseif ($signals->level->value === 'watch')
                                            Requiere atención
                                        @elseif ($signals->coverage === 'adequate')
                                            Sin señales detectadas
                                        @else
                                            Datos insuficientes
                                        @endif
                                    </span>
                                </td>
                                <td class="border-y align-middle" style="border-color: var(--border-subtle); background: var(--surface)">
                                    @if ($activeRules->isNotEmpty())
                                        <p id="{{ $rowId }}-reason">{{ $activeRules->first()->reason }}</p>
                                        @if ($activeRules->count() > 1)
                                            <p class="mt-1 text-base font-bold">+{{ $activeRules->count() - 1 }} señales</p>
                                        @endif
                                    @elseif ($signals->coverage !== 'adequate')
                                        <span>Sin datos suficientes</span>
                                    @else
                                        <span>Sin motivo activo</span>
                                    @endif
                                </td>
                                <td class="rounded-r-2xl border-y border-r text-right align-middle" style="border-color: var(--border-subtle); background: var(--surface)">
                                    <a id="{{ $rowId }}-link" data-student-link
                                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl underline decoration-2 underline-offset-4"
                                        href="{{ route('students.show', ['studentId' => $student->id]) }}"
                                        aria-label="Abrir ficha de {{ $student->display_name }}"
                                        aria-describedby="{{ $rowId }}-context {{ $rowId }}-attention{{ $activeRules->isNotEmpty() ? ' '.$rowId.'-reason' : '' }}">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($rows->getCollection()->contains(fn ($row) => $row['signals']->coverage !== 'adequate'))
                <p class="mt-2 text-base">«Datos insuficientes» indica que faltan datos para valorar algunas señales.</p>
            @endif
        @endif
        @if ($rows->hasPages())
            <nav class="student-pagination mt-5 flex flex-wrap items-center gap-2" aria-label="Páginas de alumnado">
                <button type="button" class="min-h-11 rounded-xl border-2 px-3" style="border-color: var(--border)" @disabled($rows->onFirstPage()) x-on:click="changePage({{ $rows->currentPage() - 1 }}, $el)">Anterior</button>
                @for ($page = 1; $page <= $rows->lastPage(); $page++)
                    @if ($page === 1 || $page === $rows->lastPage() || abs($page - $rows->currentPage()) <= 1)
                        @if ($page === $rows->currentPage())
                            <span class="inline-flex min-h-11 min-w-11 items-center justify-center font-bold" aria-current="page"><span class="sr-only">Página </span>{{ $page }}</span>
                        @else
                            <button type="button" class="min-h-11 min-w-11 rounded-xl border-2 px-3" style="border-color: var(--border)" aria-label="Página {{ $page }}" x-on:click="changePage({{ $page }}, $el)">{{ $page }}</button>
                        @endif
                    @elseif ($page === 2 || $page === $rows->lastPage() - 1)
                        <span aria-hidden="true">…</span>
                    @endif
                @endfor
                <button type="button" class="min-h-11 rounded-xl border-2 px-3" style="border-color: var(--border)" @disabled(! $rows->hasMorePages()) x-on:click="changePage({{ $rows->currentPage() + 1 }}, $el)">Siguiente</button>
            </nav>
        @endif
    </section>
</div>
