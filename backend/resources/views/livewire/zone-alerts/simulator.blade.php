<div class="dashboard-page notice-board" x-data="{
    busy: false,
    activeZone: null,
    statusMessage: '',
    errorMessage: '',
    async sendPulse(id) {
        if (this.busy) return;
        this.busy = true;
        this.activeZone = id;
        this.errorMessage = '';
        this.statusMessage = 'Enviando aviso…';
        try {
            await $wire.pulse(id);
            this.statusMessage = $wire.feedbackType === 'status' ? $wire.feedback : '';
            this.errorMessage = $wire.feedbackType === 'alert' ? $wire.feedback : '';
        } catch (error) {
            this.statusMessage = '';
            this.errorMessage = 'No se ha podido confirmar el aviso. Revisa el panel antes de repetirlo.';
        } finally {
            this.busy = false;
            this.activeZone = null;
        }
    }
}">
    <header class="page-heading">
        <div class="page-heading-copy">
            <h1>Simulador de pulsadores</h1>
            <p>Demostración: genera avisos en el panel. No identifica a ningún alumno.</p>
        </div>
    </header>

    <p x-bind:class="statusMessage ? 'notice-feedback' : ''" role="status" aria-atomic="true" x-text="statusMessage"></p>
    <p x-bind:class="errorMessage ? 'notice-feedback' : ''" role="alert" aria-atomic="true" x-text="errorMessage"></p>

    <section class="notice-section" aria-labelledby="zone-list-heading">
        <div class="notice-section-heading">
            <h2 id="zone-list-heading">Zonas disponibles</h2>
        </div>

        @forelse ($zones as $zone)
            <article wire:key="zone-{{ $zone->id }}" class="notice-card">
                <div class="notice-card-main">
                    <h3>{{ $zone->name }}</h3>
                </div>
                <div class="notice-card-action">
                    <button
                        type="button"
                        x-on:click="sendPulse({{ $zone->id }})"
                        x-bind:aria-disabled="busy"
                        class="notice-button notice-button-primary"
                    >
                        <span x-show="activeZone !== {{ $zone->id }}">Solicitar ayuda en {{ $zone->name }}</span>
                        <span x-show="activeZone === {{ $zone->id }}" x-cloak>Enviando…</span>
                    </button>
                </div>
            </article>
        @empty
            <p class="notice-empty">No hay zonas disponibles.</p>
        @endforelse
    </section>
</div>
