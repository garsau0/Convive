@assets
@vite('resources/js/passkeys.js')
@endassets

<div
    x-data="{
        supported: false,
        showForm: false,
        name: '',
        loading: false,
        error: null,
        result: '',
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        getDefaultPasskeyName() {
            const ua = navigator.userAgent;

            const browser = [
                { pattern: /Edg|Edge/, name: 'Edge' },
                { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
                { pattern: /Firefox|FxiOS/, name: 'Firefox' },
                { pattern: /Chrome|CriOS/, name: 'Chrome' },
                { pattern: /Safari/, name: 'Safari' },
            ].find(({ pattern }) => pattern.test(ua))?.name;

            const os = [
                { pattern: /iPhone/, name: 'iPhone' },
                { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
                { pattern: /Android/, name: 'Android' },
                { pattern: /Mac/, name: 'Mac' },
                { pattern: /Windows/, name: 'Windows' },
            ].find(({ pattern }) => pattern.test(ua))?.name;

            return [browser, os].filter(Boolean).join(' en ') || '';
        },
        init() {
            this.name = this.getDefaultPasskeyName();
            this.updateSupport();

            window.addEventListener('passkeys:ready', () => this.updateSupport(), { once: true });
        },
        async register() {
            if (this.loading || !this.name.trim()) return;

            const focusedInForm = this.$refs.registrationForm?.contains(document.activeElement);
            this.loading = true;
            this.error = null;
            this.result = '';

            try {
                await window.Passkeys.register({ name: this.name });
                this.result = 'Clave de acceso añadida.';
                this.name = '';
                this.closeForm(focusedInForm);
                try {
                    await $wire.loadPasskeys();
                } catch (error) {
                    this.result = 'Clave añadida. No se ha podido actualizar la lista.';
                }
            } catch (e) {
                if (e.constructor?.name !== 'UserCancelledError') {
                    this.error = 'No se pudo añadir la clave de acceso. Inténtalo de nuevo.';
                }
            } finally {
                this.loading = false;
            }
        },
        cancel() {
            if (this.loading) return;
            this.name = '';
            this.error = null;
            this.closeForm();
        },
        closeForm(wasFocused = false) {
            const restoreFocus = this.$refs.registrationForm?.contains(document.activeElement)
                || (wasFocused && document.activeElement === document.body);
            this.showForm = false;
            if (restoreFocus) this.$nextTick(() => {
                if (document.activeElement === document.body) this.$refs.addPasskey?.focus();
            });
        },
    }"
>
    <p role="alert" aria-atomic="true" x-text="error" class="text-sm text-red-600 dark:text-red-400"></p>
    <p role="status" aria-atomic="true" x-text="loading ? 'Añadiendo clave de acceso…' : result" class="text-sm"></p>
    <template x-if="!supported">
        <flux:text>Este navegador no permite usar claves de acceso.</flux:text>
    </template>

    <template x-if="supported && !showForm">
        <div>
            <flux:button
                variant="primary"
                icon="plus"
                x-ref="addPasskey"
                x-on:click="showForm = true"
            >
                Añadir clave de acceso
            </flux:button>
        </div>
    </template>

    <template x-if="supported && showForm">
        <div x-ref="registrationForm" class="space-y-4 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 p-4">
            <flux:input
                label="Nombre de la clave de acceso"
                x-model="name"
                placeholder="Por ejemplo, portátil o móvil"
                x-on:keydown.enter.prevent="register()"
                x-ref="passkeyNameInput"
                x-init="$nextTick(() => $refs.passkeyNameInput?.focus())"
            />
            <flux:text class="!mt-1">Ponle un nombre para reconocerla más adelante.</flux:text>

            <div class="flex gap-2">
                <flux:button
                    variant="primary"
                    x-on:click="register()"
                    x-bind:aria-disabled="loading || !name.trim() ? 'true' : 'false'"
                    x-bind:class="{ 'opacity-60': loading || !name.trim() }"
                >
                    Añadir clave
                </flux:button>
                <flux:button
                    variant="ghost"
                    x-on:click="cancel()"
                    x-bind:aria-disabled="loading ? 'true' : 'false'"
                    x-bind:class="{ 'opacity-60': loading }"
                >
                    Cancelar
                </flux:button>
            </div>
        </div>
    </template>
</div>
