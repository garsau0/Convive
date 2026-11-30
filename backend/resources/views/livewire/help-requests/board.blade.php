<div
    class="dashboard-page notice-board"
    x-data="{
        noticeSource: 'all',
        manualBusy: false,
        manualError: '',
        lastFocused: null,
        drafts: {},
        submissions: {},
        draftVersion: 0,
        newNoticeMessage: '',
        announcementFrame: null,
        recoveryMessage: '',
        resolutionFocusError: '',
        observer: null,
        init() {
            this.observer = new MutationObserver(records => {
                for (const [key, draft] of Object.entries(this.drafts)) {
                    const field = this.$el.querySelector('[data-draft-key=\'' + key + '\']');
                    if (!draft.unavailable && (!field || !this.visible(field))) {
                        this.drafts[key] = { ...draft, unavailable: true };
                        this.recoveryMessage = 'El aviso ha cambiado. La nota se conserva en esta pantalla.';
                    } else if (!draft.unavailable && field && field !== draft.field && field.value === '') {
                        field.value = draft.text;
                        this.drafts[key] = { ...draft, field };
                    } else if (!draft.unavailable && field && field !== draft.field && field.value !== draft.text) {
                        this.drafts[key] = { ...draft, unavailable: true };
                        this.recoveryMessage = 'El aviso ha cambiado. La nota se conserva en esta pantalla.';
                    }
                }
                this.recoverFocus(records);
            });
            this.observer.observe(this.$el, { childList: true, characterData: true, attributes: true, subtree: true });
        },
        destroy() {
            this.observer?.disconnect();
            cancelAnimationFrame(this.announcementFrame);
        },
        visible(element) {
            if (!element?.isConnected || element.closest('[hidden], [inert], [aria-hidden=true]')) return false;
            for (let parent = element.parentElement; parent; parent = parent.parentElement) {
                if (parent.tagName === 'DETAILS' && !parent.open && !parent.querySelector('summary')?.contains(element)) return false;
            }
            const style = getComputedStyle(element);
            return element.getClientRects().length > 0 && style.visibility === 'visible';
        },
        usable(element) {
            return this.visible(element) && !element.matches(':disabled, [aria-disabled=true]') && typeof element.focus === 'function';
        },
        recoverFocus(records) {
            const previous = this.lastFocused;
            if (!previous || !document.hasFocus()) return;
            const active = document.activeElement;
            if (active !== document.body && active !== previous.element) return;
            if (active === previous.element && this.usable(active)) return;
            if (previous.element.isConnected && previous.element.matches(':disabled, [aria-disabled=true]')) return;

            // El foco en body no basta: el lector puede estar recorriendo contenido estático.
            // Livewire también puede desconectar y reinsertar el mismo nodo al reordenar la lista.
            if (this.usable(previous.element) && !records.some(record =>
                [...record.removedNodes].some(node => node.contains(previous.element))
            )) return;

            const cards = previous.key
                ? [...this.$el.querySelectorAll('[data-notice-key]')].filter(card => card.dataset.noticeKey === previous.key && this.visible(card))
                : [];
            const candidates = [previous.element];
            for (const card of cards) {
                if (previous.action) candidates.push(...card.querySelectorAll('[data-notice-action=\'' + previous.action + '\']'));
                candidates.push(card.querySelector('h3'));
            }
            if (previous.kind === 'copy') candidates.push(...this.$el.querySelectorAll('[data-copy-button]'));
            if (previous.kind === 'retry') candidates.push(this.$el.querySelector('[data-refresh-button]'));
            candidates.push(document.getElementById(previous.section || 'pending-heading'));
            for (const destination of candidates) {
                if (!this.usable(destination)) continue;
                destination.focus();
                if (document.activeElement === destination) {
                    if (previous.key && !cards.length && !this.drafts[previous.key]?.unavailable) {
                        this.recoveryMessage = 'El aviso ya no está disponible en esta sección.';
                    }
                    return;
                }
            }
        },
        rememberFocus(event) {
            if (event.target === document.body) return;
            const card = event.target.closest('[data-notice-key]');
            const special = event.target.closest('[data-focus-kind]');
            this.lastFocused = this.$el.contains(event.target) && (card || special)
                ? { element: event.target, key: card?.dataset.noticeKey || special?.dataset.focusKey, action: event.target.dataset.noticeAction, kind: special?.dataset.focusKind, section: card?.closest('section')?.getAttribute('aria-labelledby') || special?.dataset.focusSection || 'history-heading' }
                : null;
        },
        rememberDraft(event) {
            const field = event.target.closest('[data-draft-key]');
            if (!field) return;
            this.resolutionFocusError = '';
            const key = field.dataset.draftKey;
            if (this.drafts[key]?.unavailable) return;
            this.draftVersion++;
            if (field.value) this.drafts[key] = { text: field.value, label: field.dataset.draftLabel, unavailable: false, field, version: this.draftVersion };
            else delete this.drafts[key];
            if (!Object.values(this.drafts).some(draft => draft.unavailable)) this.recoveryMessage = '';
        },
        clearRecoveryMessage() {
            if (!Object.values(this.drafts).some(draft => draft.unavailable)) this.recoveryMessage = '';
        },
        validateResolution(event, note) {
            this.resolutionFocusError = '';
            if (note.value.trim()) return '';

            event.preventDefault();
            event.stopImmediatePropagation();
            const message = 'Escribe una nota breve para resolver el aviso.';
            const alreadyFocused = document.activeElement === note;
            this.$nextTick(() => {
                if (!alreadyFocused && this.usable(note)) note.focus();
                if (alreadyFocused || document.activeElement !== note) this.resolutionFocusError = message;
            });
            return message;
        },
        rememberSubmission(event) {
            const field = event.target.querySelector('[data-draft-key]');
            if (!field) return;
            const key = field.dataset.draftKey;
            if (field.value && !this.drafts[key]) {
                this.drafts[key] = { text: field.value, label: field.dataset.draftLabel, unavailable: false, field, version: ++this.draftVersion };
            }
            this.submissions[key] = { text: field.value, version: this.drafts[key]?.version };
        },
        confirmResolution(detail) {
            const submitted = this.submissions[detail.key];
            const draft = this.drafts[detail.key];
            if (submitted && draft && submitted.text === detail.note && draft.version === submitted.version && draft.text === detail.note) {
                delete this.drafts[detail.key];
            }
            delete this.submissions[detail.key];
            if (!Object.values(this.drafts).some(item => item.unavailable)) this.recoveryMessage = '';
        },
        announceNotices(message) {
            cancelAnimationFrame(this.announcementFrame);
            this.newNoticeMessage = '';
            this.announcementFrame = requestAnimationFrame(() => { this.newNoticeMessage = message });
        },
        discardDraft(key) {
            delete this.drafts[key];
            this.recoveryMessage = Object.values(this.drafts).some(draft => draft.unavailable)
                ? 'Quedan notas conservadas en esta pantalla.'
                : '';
        }
    }"
    wire:poll.3s="refreshBoard"
    x-on:focusin.window="rememberFocus($event)"
    x-on:pointerdown.window="if (lastFocused && !lastFocused.element.contains($event.target)) lastFocused = null"
    x-on:input="rememberDraft($event)"
    x-on:submit.capture="rememberSubmission($event)"
    x-on:resolution-confirmed="confirmResolution($event.detail)"
    x-on:new-notices="announceNotices($event.detail.message)"
>
    <div class="notice-announcements" wire:ignore>
        <p role="status" aria-atomic="true" x-text="newNoticeMessage"></p>
        <p role="alert" x-text="resolutionFocusError"></p>
    </div>

    <header class="page-heading">
        <div class="page-heading-copy">
            <h1>Avisos</h1>
            <p>Solicitudes de ayuda individual y pulsadores de zona.</p>
        </div>

        <dl class="notice-summary" aria-label="Resumen de avisos">
            <div>
                <dt>Pendientes</dt>
                <dd>{{ $hasLoadedBoard ? $pendingCount : '—' }}</dd>
            </div>
            <div>
                <dt>En camino</dt>
                <dd>{{ $hasLoadedBoard ? $onTheWayCount : '—' }}</dd>
            </div>
            <div>
                <dt>Resueltos hoy</dt>
                @if ($canViewResolvedToday && $hasLoadedBoard)
                    <dd>{{ $resolvedTodayCount }}</dd>
                @elseif (! $hasLoadedBoard)
                    <dd><span aria-hidden="true">—</span><span class="sr-only">Datos no disponibles</span></dd>
                @else
                    <dd><span aria-hidden="true">—</span><span class="sr-only">Solo coordinación</span></dd>
                @endif
            </div>
        </dl>
    </header>

    <div class="notice-toolbar">
        <button class="notice-button" style="width: auto; min-height: 2.75rem" x-bind:class="noticeSource === 'all' ? 'notice-button-primary' : 'notice-button-secondary'" type="button" x-on:click="noticeSource = 'all'" x-bind:aria-pressed="noticeSource === 'all'">Todos</button>
        <button class="notice-button" style="width: auto; min-height: 2.75rem" x-bind:class="noticeSource === 'individual' ? 'notice-button-primary' : 'notice-button-secondary'" type="button" x-on:click="noticeSource = 'individual'" x-bind:aria-pressed="noticeSource === 'individual'">
            <svg class="lucide-icon mr-2" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="6"/><path d="M9 6 10 2h4l1 4"/><path d="m9 18 1 4h4l1-4"/></svg>
            Ayuda individual
        </button>
        <button class="notice-button" style="width: auto; min-height: 2.75rem" x-bind:class="noticeSource === 'zone' ? 'notice-button-primary' : 'notice-button-secondary'" type="button" x-on:click="noticeSource = 'zone'" x-bind:aria-pressed="noticeSource === 'zone'">
            <x-lucide name="map-pin" class="mr-2" /> Pulsadores de zona
        </button>
        <button
            class="notice-button notice-button-secondary"
            type="button"
            wire:click="$toggle('muted')"
            aria-pressed="{{ $muted ? 'true' : 'false' }}"
        >
            {{ $muted ? 'Activar sonido de avisos' : 'Silenciar avisos' }}
        </button>
        <button class="notice-button notice-button-secondary" type="button" data-refresh-button x-bind:aria-disabled="manualBusy" x-on:click="if (!manualBusy) { manualBusy = true; manualError = ''; try { await $wire.refreshManually() } catch (error) { manualError = 'No se pudieron actualizar los avisos. Puedes volver a intentarlo.' } finally { manualBusy = false } }">
            <span wire:loading.remove wire:target="refreshManually">Actualizar</span>
            <span wire:loading wire:target="refreshManually">Actualizando avisos…</span>
        </button>
    </div>

    <div role="status" aria-live="polite" aria-atomic="true">@if ($feedbackType === 'status' && $feedback !== '')<p class="notice-feedback">{{ $feedback }}</p>@endif</div>
    <div role="alert" aria-atomic="true">@if ($feedbackType === 'alert' && $feedback !== '')<p class="notice-feedback">{{ $feedback }}</p>@endif</div>
    <div role="alert" aria-atomic="true"><p class="notice-feedback" x-show="manualError" x-text="manualError" x-cloak></p></div>
    <p role="status" aria-atomic="true">{{ $refreshStatus }}</p>
    <div wire:ignore>
        <p role="status" aria-atomic="true" x-text="recoveryMessage"></p>
        <template x-for="key in Object.keys(drafts)" :key="key">
            <section x-show="drafts[key].unavailable" class="notice-feedback" x-cloak>
                <p>La nota de <strong x-text="drafts[key].label"></strong> ya no se puede editar en este aviso. Comprueba su estado antes de usarla.</p>
                <p class="whitespace-pre-wrap" x-text="drafts[key].text"></p>
                <button class="notice-button notice-button-secondary" type="button" data-copy-button data-focus-kind="copy" data-focus-section="pending-heading" x-on:click="discardDraft(key)">Descartar copia de la nota</button>
            </section>
        </template>
    </div>

    @if ($refreshError !== '')
        <div class="notice-error">
            <p>{{ $refreshError }} Puedes volver a intentarlo.</p>
            <button class="notice-button notice-button-secondary" type="button" data-focus-kind="retry" data-focus-section="pending-heading" wire:click="refreshManually" wire:loading.attr="disabled" wire:target="refreshManually">
                Reintentar
            </button>
        </div>
    @endif

    @if ($undoRequestId !== null)
        <section class="undo-resolution" aria-label="Deshacer resolución">
            <p>Aviso resuelto</p>
            <button class="notice-button notice-button-secondary" type="button" data-focus-kind="undo" data-focus-key="individual-{{ $undoRequestId }}" data-focus-section="on-the-way-heading" wire:click="undoResolution" wire:loading.attr="disabled" wire:target="undoResolution" aria-label="Deshacer la resolución del aviso">
                Deshacer
            </button>
        </section>
    @endif

    <section class="notice-section" aria-labelledby="pending-heading" wire:key="notice-pending-section">
        <div class="notice-section-heading">
            <h2 id="pending-heading" tabindex="-1">Avisos pendientes</h2>
            <span>{{ count($pendingNotices) }}</span>
        </div>

        @if (! $hasLoadedBoard)
            <p class="notice-empty">No se han podido cargar los avisos.</p>
        @elseif ($pendingNotices === [])
            <p class="notice-empty">No hay avisos pendientes.</p>
        @else
            <p class="notice-empty" x-cloak x-show="(noticeSource === 'individual' && {{ count(array_filter($pendingNotices, fn ($notice) => $notice['source'] === 'individual')) }} === 0) || (noticeSource === 'zone' && {{ count(array_filter($pendingNotices, fn ($notice) => $notice['source'] === 'zone')) }} === 0)">No hay avisos pendientes de este tipo.</p>
            <ul class="notice-list">
                @foreach ($pendingNotices as $notice)
                    <li wire:key="pending-{{ $notice['source'] }}-{{ $notice['id'] }}" x-show="noticeSource === 'all' || noticeSource === '{{ $notice['source'] }}'">
                        <article
                            @if ($notice['source'] === 'individual') id="notice-{{ $notice['id'] }}" @endif
                            data-notice-key="{{ $notice['source'] }}-{{ $notice['id'] }}"
                            class="notice-card"
                        >
                            <div class="notice-card-main">
                                <div class="notice-card-heading">
                                    <h3 tabindex="-1">{{ $notice['source'] === 'individual' ? 'Solicitud de ayuda · '.$notice['student'] : 'Solicitud de ayuda anónima' }} <span class="sr-only">· Pendiente</span></h3>
                                </div>
                                <dl class="notice-details">
                                    <div class="notice-meta">
                                        <dt>Origen:</dt> <dd>{{ $notice['source'] === 'individual' ? $notice['source_label'] : 'Pulsador de zona' }}</dd>
                                    </div>
                                    @if ($notice['source'] === 'individual')
                                        <div class="notice-meta"><dt>Grupo:</dt> <dd>{{ $notice['group'] }}</dd></div>
                                    @elseif ($notice['presses'] > 1)
                                        <div class="notice-meta"><dt>Pulsaciones agrupadas:</dt> <dd>{{ $notice['presses'] }}</dd></div>
                                    @endif
                                    <div>
                                        <dt class="sr-only">Ubicación</dt>
                                        <dd class="notice-location">
                                            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                                                <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"></path>
                                                <circle cx="12" cy="9" r="2.25"></circle>
                                            </svg>
                                            <span>{{ $notice['source'] === 'individual' ? $notice['location_label'] : 'Zona: '.$notice['zone'] }}</span>
                                        </dd>
                                    </div>
                                    <div class="notice-meta"><dt>Fecha y hora:</dt> <dd><time datetime="{{ $notice['created_at_iso'] }}">{{ $notice['created_at'] }}</time></dd></div>
                                    <div><dt class="sr-only">Estado</dt> <dd class="notice-state">Pendiente</dd></div>
                                    @if ($notice['responder'])
                                        <div class="notice-responder"><dt>Responsable:</dt> <dd>{{ $notice['responder'] }}</dd></div>
                                    @endif
                                </dl>
                            </div>
                            <div class="notice-card-action">
                                @if ($notice['source'] === 'individual')
                                    <button
                                        class="notice-button notice-button-primary"
                                        type="button"
                                        data-notice-action="claim"
                                        x-on:click="clearRecoveryMessage()"
                                        wire:click="claim({{ $notice['id'] }})"
                                        wire:loading.attr="disabled"
                                        wire:target="claim({{ $notice['id'] }})"
                                    >
                                        <span wire:loading.remove wire:target="claim({{ $notice['id'] }})">Voy yo</span>
                                        <span wire:loading wire:target="claim({{ $notice['id'] }})">Guardando…</span>
                                    </button>
                                @else
                                    <button
                                        class="notice-button notice-button-primary"
                                        type="button"
                                        data-notice-action="claim"
                                        x-on:click="clearRecoveryMessage()"
                                        wire:click="claimZoneAlert({{ $notice['id'] }})"
                                        wire:loading.attr="disabled"
                                        wire:target="claimZoneAlert({{ $notice['id'] }})"
                                    >
                                        <span wire:loading.remove wire:target="claimZoneAlert({{ $notice['id'] }})">Voy yo</span>
                                        <span wire:loading wire:target="claimZoneAlert({{ $notice['id'] }})">Guardando…</span>
                                    </button>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="notice-section" aria-labelledby="on-the-way-heading" wire:key="notice-on-the-way-section">
        <div class="notice-section-heading">
            <h2 id="on-the-way-heading" tabindex="-1">Avisos en camino</h2>
            <span>{{ count($onTheWayNotices) }}</span>
        </div>

        @if (! $hasLoadedBoard)
            <p class="notice-empty">No se han podido cargar los avisos.</p>
        @elseif ($onTheWayNotices === [])
            <p class="notice-empty">No hay avisos en camino.</p>
        @else
            <p class="notice-empty" x-cloak x-show="(noticeSource === 'individual' && {{ count(array_filter($onTheWayNotices, fn ($notice) => $notice['source'] === 'individual')) }} === 0) || (noticeSource === 'zone' && {{ count(array_filter($onTheWayNotices, fn ($notice) => $notice['source'] === 'zone')) }} === 0)">No hay avisos en camino de este tipo.</p>
            <ul class="notice-list">
                @foreach ($onTheWayNotices as $notice)
                    <li wire:key="on-the-way-{{ $notice['source'] }}-{{ $notice['id'] }}" x-show="noticeSource === 'all' || noticeSource === '{{ $notice['source'] }}'">
                        <article
                            @if ($notice['source'] === 'individual') id="notice-{{ $notice['id'] }}" @endif
                            data-notice-key="{{ $notice['source'] }}-{{ $notice['id'] }}"
                            class="notice-card"
                        >
                            <div class="notice-card-main">
                                <div class="notice-card-heading">
                                    <h3 id="on-the-way-{{ $notice['source'] }}-{{ $notice['id'] }}-heading" tabindex="-1">{{ $notice['source'] === 'individual' ? 'Solicitud de ayuda · '.$notice['student'] : 'Solicitud de ayuda anónima' }} <span class="sr-only">· En camino</span></h3>
                                </div>
                                <dl class="notice-details">
                                    <div class="notice-meta">
                                        <dt>Origen:</dt> <dd>{{ $notice['source'] === 'individual' ? $notice['source_label'] : 'Pulsador de zona' }}</dd>
                                    </div>
                                    @if ($notice['source'] === 'individual')
                                        <div class="notice-meta"><dt>Grupo:</dt> <dd>{{ $notice['group'] }}</dd></div>
                                    @elseif ($notice['presses'] > 1)
                                        <div class="notice-meta"><dt>Pulsaciones agrupadas:</dt> <dd>{{ $notice['presses'] }}</dd></div>
                                    @endif
                                    <div>
                                        <dt class="sr-only">Ubicación</dt>
                                        <dd class="notice-location">
                                            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                                                <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"></path>
                                                <circle cx="12" cy="9" r="2.25"></circle>
                                            </svg>
                                            <span>{{ $notice['source'] === 'individual' ? $notice['location_label'] : 'Zona: '.$notice['zone'] }}</span>
                                        </dd>
                                    </div>
                                    <div class="notice-meta"><dt>Fecha y hora:</dt> <dd><time datetime="{{ $notice['created_at_iso'] }}">{{ $notice['created_at'] }}</time></dd></div>
                                    <div><dt class="sr-only">Estado</dt> <dd class="notice-state">En camino</dd></div>
                                    <div class="notice-responder"><dt>Responsable:</dt> <dd>{{ $notice['responder'] ?? 'Sin asignar' }}</dd></div>
                                </dl>
                            </div>

                            @if ($notice['source'] === 'individual' && $notice['can_resolve'])
                                <form class="resolution-form" wire:submit="resolve({{ $notice['id'] }})" novalidate
                                    x-data="{ noteError: '' }"
                                    x-on:submit.capture="noteError = validateResolution($event, $refs.note)">
                                    <label for="resolution-note-{{ $notice['id'] }}">Nota de resolución (obligatoria)</label>
                                    <textarea
                                        id="resolution-note-{{ $notice['id'] }}"
                                        data-draft-key="individual-{{ $notice['id'] }}"
                                        data-draft-label="solicitud de ayuda · {{ $notice['student'] }}"
                                        data-notice-action="note"
                                        name="resolution_note"
                                        rows="2"
                                        maxlength="500"
                                        required
                                        x-ref="note"
                                        x-on:click="clearRecoveryMessage()"
                                        x-on:input="noteError = ''"
                                        x-bind:aria-invalid="noteError || $el.dataset.serverInvalid === 'true' ? 'true' : null"
                                        data-server-invalid="{{ $errors->has('resolutionNotes.'.$notice['id']) ? 'true' : 'false' }}"
                                        aria-describedby="resolution-error-{{ $notice['id'] }} on-the-way-individual-{{ $notice['id'] }}-heading"
                                        wire:model.blur="resolutionNotes.{{ $notice['id'] }}"
                                    ></textarea>
                                    <p id="resolution-error-{{ $notice['id'] }}" class="notice-field-error"><span wire:ignore x-text="noteError"></span><span role="alert" x-show="!noteError">@error('resolutionNotes.'.$notice['id']){{ $message }}@enderror</span></p>
                                    <button
                                        class="notice-button notice-button-primary"
                                        type="submit"
                                        data-notice-action="resolve"
                                        x-on:click="clearRecoveryMessage()"
                                        wire:loading.attr="disabled"
                                        wire:target="resolve({{ $notice['id'] }})"
                                    >
                                        <span wire:loading.remove wire:target="resolve({{ $notice['id'] }})">Marcar como resuelto</span>
                                        <span wire:loading wire:target="resolve({{ $notice['id'] }})">Guardando…</span>
                                    </button>
                                </form>
                            @elseif ($notice['source'] === 'zone' && $notice['can_resolve'])
                                <form class="resolution-form" wire:submit="resolveZoneAlert({{ $notice['id'] }})" novalidate
                                    x-data="{ noteError: '' }"
                                    x-on:submit.capture="noteError = validateResolution($event, $refs.note)">
                                    <label for="zone-resolution-note-{{ $notice['id'] }}">Nota de resolución (obligatoria)</label>
                                    <textarea
                                        id="zone-resolution-note-{{ $notice['id'] }}"
                                        data-draft-key="zone-{{ $notice['id'] }}"
                                        data-draft-label="pulsador de zona · {{ $notice['zone'] }}"
                                        data-notice-action="note"
                                        name="resolution_note"
                                        rows="2"
                                        maxlength="500"
                                        required
                                        x-ref="note"
                                        x-on:click="clearRecoveryMessage()"
                                        x-on:input="noteError = ''"
                                        x-bind:aria-invalid="noteError || $el.dataset.serverInvalid === 'true' ? 'true' : null"
                                        data-server-invalid="{{ $errors->has('resolutionNotes.zone.'.$notice['id']) ? 'true' : 'false' }}"
                                        aria-describedby="zone-resolution-error-{{ $notice['id'] }} on-the-way-zone-{{ $notice['id'] }}-heading"
                                        wire:model.blur="resolutionNotes.zone.{{ $notice['id'] }}"
                                    ></textarea>
                                    <p id="zone-resolution-error-{{ $notice['id'] }}" class="notice-field-error"><span wire:ignore x-text="noteError"></span><span role="alert" x-show="!noteError">@error('resolutionNotes.zone.'.$notice['id']){{ $message }}@enderror</span></p>
                                    <button class="notice-button notice-button-primary" type="submit" data-notice-action="resolve" x-on:click="clearRecoveryMessage()" wire:loading.attr="disabled" wire:target="resolveZoneAlert({{ $notice['id'] }})">
                                        <span wire:loading.remove wire:target="resolveZoneAlert({{ $notice['id'] }})">Marcar como resuelto</span>
                                        <span wire:loading wire:target="resolveZoneAlert({{ $notice['id'] }})">Guardando…</span>
                                    </button>
                                </form>
                            @endif
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <details class="notice-section" wire:key="notice-history" wire:ignore.self>
        <summary id="history-heading">Historial de hoy ({{ count($resolvedHistory) }})</summary>

        @if (! $hasLoadedBoard)
            <p class="notice-empty">No se ha podido cargar el historial.</p>
        @elseif ($resolvedHistory === [])
            <p class="notice-empty">No hay avisos resueltos o cancelados hoy.</p>
        @else
            <p class="notice-empty" x-cloak x-show="(noticeSource === 'individual' && {{ count(array_filter($resolvedHistory, fn ($notice) => $notice['source'] === 'individual')) }} === 0) || (noticeSource === 'zone' && {{ count(array_filter($resolvedHistory, fn ($notice) => $notice['source'] === 'zone')) }} === 0)">No hay avisos de este tipo en el historial de hoy.</p>
            <ul class="notice-list">
                @foreach ($resolvedHistory as $notice)
                    <li wire:key="history-{{ $notice['source'] }}-{{ $notice['id'] }}" x-show="noticeSource === 'all' || noticeSource === '{{ $notice['source'] }}'">
                        <article class="notice-card" data-notice-key="{{ $notice['source'] }}-{{ $notice['id'] }}">
                            <div class="notice-card-main">
                                <div class="notice-card-heading">
                                    <h3 tabindex="-1">{{ $notice['source'] === 'individual' ? 'Solicitud de ayuda · '.$notice['student'] : 'Solicitud de ayuda anónima' }} <span class="sr-only">· {{ $notice['status_label'] }}</span></h3>
                                    <span class="notice-level">{{ $notice['status_label'] }}</span>
                                </div>
                                <dl class="notice-details">
                                    <div class="notice-meta"><dt>Origen:</dt> <dd>{{ $notice['source_label'] }}</dd></div>
                                    @if ($notice['source'] === 'individual')
                                        <div class="notice-meta"><dt>Grupo:</dt> <dd>{{ $notice['group'] }}</dd></div>
                                    @elseif ($notice['presses'] > 1)
                                        <div class="notice-meta"><dt>Pulsaciones agrupadas:</dt> <dd>{{ $notice['presses'] }}</dd></div>
                                    @endif
                                    <div>
                                        <dt class="sr-only">Ubicación</dt>
                                        <dd class="notice-location">
                                            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                                                <path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"></path>
                                                <circle cx="12" cy="9" r="2.25"></circle>
                                            </svg>
                                            <span>{{ $notice['source'] === 'individual' ? $notice['location_label'] : 'Zona: '.$notice['zone'] }}</span>
                                        </dd>
                                    </div>
                                    <div class="notice-meta"><dt>Fecha y hora de solicitud:</dt> <dd><time datetime="{{ $notice['created_at_iso'] }}">{{ $notice['created_at'] }}</time></dd></div>
                                    <div class="notice-meta"><dt>Hora de cierre:</dt> <dd><time datetime="{{ $notice['finished_at'] }}">{{ $notice['time'] }}</time></dd></div>
                                    <div class="notice-responder"><dt>Responsable:</dt> <dd>{{ $notice['responder'] ?? 'Sin asignar' }}</dd></div>
                                    @if ($notice['note'])
                                        <div class="notice-meta"><dt>Nota:</dt> <dd>{{ $notice['note'] }}</dd></div>
                                    @endif
                                </dl>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </details>

</div>
