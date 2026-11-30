<div class="dashboard-page" x-data="{
    saving: false,
    interpreting: false,
    validationMessage: '',
    async interpretNarrative() {
        if (this.interpreting) return;
        this.interpreting = true;
        this.validationMessage = '';
        $wire.feedback = '';
        try {
            await $wire.interpret();
        } catch (error) {
            this.validationMessage = 'No se ha podido confirmar el análisis. Puedes continuar manualmente.';
        } finally {
            this.interpreting = false;
        }
    },
    async saveForm() {
        if (this.saving) return;
        this.saving = true;
        this.validationMessage = '';
        let failed = false;
        try {
            await $wire.save();
        } catch (error) {
            failed = true;
            this.validationMessage = 'No se ha podido confirmar el registro. Revisa la lista antes de repetirlo.';
        } finally {
            this.saving = false;
            this.$nextTick(() => {
                if (!failed && this.$el.querySelector('[data-validation-errors]')) this.validationMessage = 'No se ha podido guardar. Revisa los campos indicados.';
            });
        }
    },
    async studentAction(event, method, ...args) {
        const control = event.currentTarget;
        const form = control.form;
        const activeAtStart = document.activeElement;
        const studentId = method === 'addStudent' ? args[0] : method === 'chooseCandidate' ? args[1] : null;
        try {
            await $wire[method](...args);
        } catch (error) {
            this.validationMessage = 'No se ha podido confirmar el cambio. Revisa el alumnado.';
            return;
        }
        this.$nextTick(() => {
            if (!document.hasFocus() || (document.activeElement !== document.body && document.activeElement !== control)) return;
            if (studentId !== null && (activeAtStart === control || activeAtStart === document.body)) {
                const participation = form.querySelector('#incident-participation-' + studentId);
                if (participation) participation.focus();
                return;
            }
            if (activeAtStart !== control) return;
            const usable = element => element?.isConnected && !element.disabled && !element.closest('[hidden], [inert], [aria-hidden=true]') && element.getClientRects().length && getComputedStyle(element).visibility === 'visible';
            if (usable(control)) return;
            for (const destination of [form.querySelector('#student-search'), form.querySelector('#incident-students-heading')]) {
                if (!usable(destination)) continue;
                destination.focus();
                if (document.activeElement === destination) break;
            }
        });
    }
}" x-init="
    $watch('$wire.interpreted || $wire.manual', value => {
        const analysisWasRunning = interpreting;
        $nextTick(() => {
            if (analysisWasRunning && (document.activeElement !== document.body || !document.hasFocus())) return;
            (value ? $refs.reviewHeading : $refs.narrativeHeading)?.focus();
        });
    });
    if (@js(request()->boolean('analyze_with_ai'))) $nextTick(() => ($wire.feedback ? $refs.analysisResult : $refs.reviewHeading || $refs.narrativeHeading)?.focus());
">
    <header class="mb-8 flex flex-col gap-3 border-b-2 pb-6" style="border-color: var(--border)">
        <h1 class="text-3xl font-bold">Registrar incidencia</h1>
        @if ($witnessReportId)
            <p class="w-fit rounded-lg border-2 px-3 py-1 text-base font-bold" style="border-color: var(--border)">
                Comunicación anónima · sin verificar
            </p>
            <p>La zona y el momento declarados tienen prioridad. El análisis no verifica los hechos.</p>
        @endif
        @if ($demoMode)
            <p class="w-fit rounded-lg border-2 px-3 py-1 text-base font-bold" style="border-color: var(--border)">Modo demostración</p>
        @endif
    </header>

    <div role="status" aria-atomic="true" wire:ignore>
        <p x-ref="analysisResult" tabindex="-1" class="empty:hidden mb-5 rounded-xl border-2 p-4" style="border-color: var(--border)"
            x-text="interpreting ? 'Analizando el relato con IA. Espera a que termine.' : ($wire.feedback || ($wire.interpreted ? 'Análisis completado. Revisa la propuesta antes de registrar la incidencia.' : ''))">{{ $feedback }}</p>
    </div>

    <p role="status" aria-atomic="true" x-text="validationMessage"></p>
    @if ($errors->any()) <span data-validation-errors hidden></span> @endif
    <form x-on:submit.prevent="saveForm()" class="grid gap-6">
        @if (! $interpreted && ! $manual)
            <section class="grid gap-4 rounded-2xl border-2 bg-white p-4 sm:p-6" style="border-color: var(--border)">
                <div>
                    <h2 x-ref="narrativeHeading" tabindex="-1" class="text-xl font-bold">Describe lo ocurrido</h2>
                    <p class="mt-2">Escribe lo que has observado o utiliza el dictado.</p>
                </div>
                <label for="incident-narrative" class="font-bold">¿Qué ha ocurrido? @if ($canInterpret)(obligatorio para analizar con IA)@endif</label>
                <textarea id="incident-narrative" class="min-h-40 w-full rounded-xl" wire:model.live="narrative" maxlength="2000" aria-describedby="narrative-help{{ $errors->has('narrative') ? ' incident-narrative-error' : '' }}" @error('narrative') aria-invalid="true" @enderror></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p id="narrative-help">Escribe lo que has observado.</p>
                    <x-local-dictation field-id="incident-narrative" />
                </div>
                @error('narrative') <p id="incident-narrative-error" role="alert">{{ $message }}</p> @enderror
                <div class="flex flex-wrap gap-3">
                    @if ($canInterpret)
                        <button class="inline-flex min-h-11 items-center gap-2 rounded-xl px-5 font-bold" style="background: var(--primary); color: var(--on-action)" type="button" x-on:click="interpretNarrative()" x-bind:aria-disabled="interpreting">
                            <x-lucide name="sparkles" /> Analizar relato con IA
                        </button>
                    @endif
                    <button class="inline-flex min-h-11 items-center gap-2 rounded-xl border-2 px-5 font-bold" style="border-color: var(--border)" type="button" wire:click="useManual">
                        <x-lucide name="pencil-line" /> Completar manualmente
                    </button>
                </div>
                @if ($canInterpret)
                    <p>La IA propone los datos de la incidencia. Puedes revisarlos y modificarlos antes de registrarla.</p>
                @endif
            </section>
        @else
            <p class="rounded-xl border-2 p-4" style="border-color: var(--border)">
                Revisa los datos antes de registrar la incidencia.
            </p>
            @if ($unknowns !== [])
                <p class="rounded-xl border-2 p-4" style="border-color: var(--border)">
                    Falta concretar: {{ implode('; ', $unknowns) }}
                </p>
            @endif
            @if ($narrative !== '')
                <details class="rounded-xl border-2 bg-white p-4" style="border-color: var(--border)" @if ($errors->has('narrative')) open @endif>
                    <summary class="min-h-11 cursor-pointer font-bold">Relato original</summary>
                    <label class="mt-3 grid gap-2" for="incident-narrative-review">
                        <span class="font-bold">Puedes corregir el relato</span>
                        <textarea id="incident-narrative-review" class="min-h-28 w-full rounded-xl" wire:model.live="narrative" maxlength="2000" @error('narrative') aria-invalid="true" aria-describedby="incident-review-narrative-error" @enderror></textarea>
                    </label>
                </details>
            @endif
            <section class="grid gap-5 rounded-2xl border-2 bg-white p-4 sm:p-6" style="border-color: var(--border)">
                <div>
                    <h2 x-ref="reviewHeading" tabindex="-1" class="text-xl font-bold">{{ $interpreted ? 'Análisis terminado: revisa y confirma' : 'Revisa y confirma' }}</h2>
                    @if ($interpreted)
                        <p class="mt-2">Análisis terminado. Los datos propuestos por IA pueden modificarse antes del registro.</p>
                    @else
                        <p class="mt-2">Completa los datos antes de registrar la incidencia.</p>
                    @endif
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-2">
                    <label class="font-bold" for="incident-type">Tipo de incidencia (obligatorio)</label>
                    <select id="incident-type" class="w-full rounded-xl" wire:model="type" aria-required="true" @error('type') aria-invalid="true" aria-describedby="incident-type-error" @enderror>
                        @foreach ($typeLabels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </select>
                    @error('type') <p id="incident-type-error">{{ $message }}</p> @enderror
                </div>

                <fieldset class="grid min-w-0 gap-3 sm:col-span-2" @error('selectedStudents') aria-describedby="incident-students-error" @enderror>
                    <legend id="incident-students-heading" tabindex="-1" class="font-bold">Alumnado implicado</legend>
                    @forelse ($selected as $student)
                        <div wire:key="selected-student-{{ $student->id }}" class="flex min-h-11 flex-wrap items-center justify-between gap-3 rounded-xl border p-3" style="border-color: var(--border-subtle)">
                            <span><strong>{{ $student->display_name }}</strong> · {{ $student->group ?: 'Sin grupo' }}</span>
                            <div class="grid gap-1">
                                <label class="font-bold" for="incident-participation-{{ $student->id }}">Participación<span class="sr-only"> de {{ $student->display_name }} · {{ $student->group ?: 'Sin grupo' }}</span></label>
                                <select id="incident-participation-{{ $student->id }}" class="min-h-11 rounded-xl" wire:model="selectedStudents.{{ $student->id }}" @error('selectedStudents.'.$student->id) aria-invalid="true" aria-describedby="incident-student-{{ $student->id }}-error" @enderror>
                                    <option value="involved">Implicado</option>
                                    <option value="affected">Afectado</option>
                                </select>
                            </div>
                            @error('selectedStudents.'.$student->id) <p id="incident-student-{{ $student->id }}-error">{{ $message }}</p> @enderror
                            <button class="min-h-11 underline" type="button" x-on:click="studentAction($event, 'removeStudent', {{ $student->id }})" aria-label="Quitar a {{ $student->display_name }}">Quitar</button>
                        </div>
                    @empty
                        <p>No hay alumnado seleccionado.</p>
                    @endforelse
                    @foreach ($ambiguousCandidates as $reference => $ids)
                        @if (! isset($candidateSelections[$reference]))
                            <div wire:key="incident-candidate-{{ sha1($reference) }}" class="grid gap-2"
                                x-data="{ candidateId: '', confirming: false }">
                                <label for="candidate-{{ $loop->index }}">Elige el alumno mencionado</label>
                                <select id="candidate-{{ $loop->index }}" class="w-full rounded-xl" x-model="candidateId">
                                    <option value="">Elige una opción</option>
                                    @foreach ($ambiguousStudents->whereIn('id', $ids) as $candidate)
                                        <option value="{{ $candidate->id }}">{{ $candidate->display_name }} · {{ $candidate->group ?: 'Sin grupo' }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="min-h-11 justify-self-start underline disabled:cursor-not-allowed disabled:no-underline"
                                    data-reference="{{ $reference }}" x-bind:disabled="!candidateId" x-bind:aria-disabled="confirming"
                                    x-on:click="
                                        if (!candidateId || confirming) return;
                                        confirming = true;
                                        try {
                                            await studentAction($event, 'chooseCandidate', $el.dataset.reference, Number(candidateId));
                                        } finally {
                                            confirming = false;
                                        }
                                    ">Confirmar alumno</button>
                            </div>
                        @endif
                    @endforeach
                    <label for="student-search" class="font-bold">Añadir otro alumno</label>
                    <input id="student-search" class="w-full rounded-xl" type="search" wire:model.live.debounce.300ms="studentSearch" autocomplete="off">
                    <p wire:key="incident-student-search-status" role="status" aria-atomic="true">
                        <span wire:loading.delay wire:target="studentSearch">Buscando alumnos…</span>
                        <span wire:loading.remove.delay wire:target="studentSearch">
                            @if (trim($studentSearch) !== '')
                                {{ match ($students->count()) {
                                    0 => 'No se han encontrado alumnos.',
                                    1 => 'Se muestra 1 coincidencia.',
                                    default => 'Se muestran '.$students->count().' coincidencias.',
                                } }}
                            @endif
                        </span>
                    </p>
                    @if ($students->isNotEmpty())
                        <ul class="grid gap-2" aria-label="Resultados de alumnado">
                            @foreach ($students as $student)
                                <li wire:key="student-result-{{ $student->id }}"><button class="min-h-11 underline" type="button" x-on:click="studentAction($event, 'addStudent', {{ $student->id }})">{{ $student->display_name }} · {{ $student->group ?: 'Sin grupo' }}</button></li>
                            @endforeach
                        </ul>
                    @endif
                    @error('selectedStudents') <p id="incident-students-error">{{ $message }}</p> @enderror
                </fieldset>

                <div class="grid content-start gap-2">
                    <div>
                        <label class="font-bold" for="incident-zone">Zona</label>
                        @if ($zoneEstimated)<span id="incident-zone-proposal" class="ml-2 text-base">Propuesta</span>@endif
                    </div>
                    <select id="incident-zone" class="w-full rounded-xl" wire:model="zoneId"
                        @if ($zoneEstimated || $errors->has('zoneId'))
                            aria-describedby="{{ trim(($zoneEstimated ? 'incident-zone-proposal ' : '').($errors->has('zoneId') ? 'incident-zone-error' : '')) }}"
                        @endif
                        @error('zoneId') aria-invalid="true" @enderror>
                        <option value="">Sin zona confirmada</option>
                        @foreach ($zones as $zone)<option value="{{ $zone->id }}">{{ $zone->name }}</option>@endforeach
                    </select>
                    @error('zoneId') <p id="incident-zone-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-2">
                    <label class="font-bold" for="incident-date">
                        Fecha (obligatorio)
                        @if ($timeEstimated)<span class="ml-2 text-base">Propuesta</span>@endif
                    </label>
                    <input id="incident-date" class="w-full rounded-xl" type="date" wire:model="occurredDate" aria-required="true" @error('occurredDate') aria-invalid="true" aria-describedby="incident-date-error" @enderror>
                    @error('occurredDate') <p id="incident-date-error">{{ $message }}</p> @enderror
                    <label class="font-bold" for="incident-time">Hora (obligatorio)</label>
                    <input id="incident-time" class="w-full rounded-xl" type="time" wire:model="occurredTime" aria-required="true" @error('occurredTime') aria-invalid="true" aria-describedby="incident-time-error" @enderror>
                    @error('occurredTime') <p id="incident-time-error">{{ $message }}</p> @enderror
                </div>
                </div>
                <div class="grid gap-2">
                    <label class="font-bold" for="incident-description">Descripción objetiva (obligatorio)</label>
                    <textarea id="incident-description" class="min-h-32 w-full rounded-xl" wire:model="description" maxlength="2000" aria-required="true" @error('description') aria-invalid="true" aria-describedby="incident-description-error" @enderror></textarea>
                    @error('description') <p id="incident-description-error">{{ $message }}</p> @enderror
                </div>
                @error('narrative') <p id="incident-review-narrative-error">{{ $message }}</p> @enderror
                <div class="flex flex-wrap gap-3 border-t pt-5" style="border-color: var(--border-subtle)">
                    <button class="inline-flex min-h-11 items-center rounded-xl px-5 font-bold" style="background: var(--primary); color: var(--on-action)" type="submit" x-bind:aria-disabled="saving">
                        <span x-text="saving ? 'Guardando…' : 'Registrar incidencia'"></span>
                    </button>
                    <span role="status" aria-atomic="true" x-text="saving ? 'Guardando incidencia…' : ''"></span>
                    <button class="inline-flex min-h-11 items-center rounded-xl border-2 px-5 font-bold" style="border-color: var(--border)" type="button" wire:click="backToNarrative">
                        Volver al relato
                    </button>
                </div>
            </section>
        @endif
    </form>
</div>
