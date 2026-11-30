@props([
    'optionsRoute' => 'passkey.login-options',
    'submitRoute' => 'passkey.login',
    'label' => 'Iniciar sesión con una clave de acceso',
    'loadingLabel' => 'Comprobando la clave de acceso…',
    'separator' => 'O continúa con tu correo',
])

@assets
@vite('resources/js/passkeys.js')
@endassets

<div
    x-data="{
        supported: false,
        supportChecked: false,
        loading: false,
        error: null,
        updateSupport() {
            if (!window.Passkeys) return;
            this.supported = Boolean(window.Passkeys?.isSupported());
            this.supportChecked = true;
        },
        init() {
            this.updateSupport();

            window.addEventListener('passkeys:ready', () => this.updateSupport(), { once: true });
        },
        async verify() {
            if (this.loading || !this.supported) return;
            this.loading = true;
            this.error = null;
            try {
                const response = await window.Passkeys.verify({
                    routes: {
                        options: '{{ route($optionsRoute) }}',
                        submit: '{{ route($submitRoute) }}',
                    },
                });
                Livewire.navigate(response.redirect || '/dashboard');
            } catch (e) {
                if (e.constructor?.name !== 'UserCancelledError') {
                    this.error = 'No se pudo iniciar sesión con la clave de acceso. Prueba con tu contraseña.';
                }
            } finally {
                this.loading = false;
            }
        },
    }"
>
    <p role="status" aria-atomic="true" x-text="loading ? @js($loadingLabel) : ''" class="text-sm text-center"></p>
    <p role="alert" aria-atomic="true" x-text="error" class="text-sm text-center text-red-600 dark:text-red-400"></p>
    <p x-show="supportChecked && !supported" x-cloak class="text-sm text-center">Este navegador no permite usar claves de acceso. Usa tu contraseña.</p>
    <template x-if="supported">
        <div>
            <div class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-2">
                <flux:button
                    variant="outline"
                    icon="finger-print"
                    class="w-full h-auto whitespace-normal text-center"
                    x-on:click="verify()"
                    x-bind:aria-disabled="loading ? 'true' : 'false'"
                    x-bind:class="{ 'opacity-60': loading }"
                >
                    {{ $label }}
                </flux:button>
            </div>

            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-zinc-200 dark:border-zinc-700"></div>
                </div>
                <div class="relative flex justify-center text-xs uppercase">
                    <span class="px-2 text-zinc-500 dark:text-zinc-400 bg-white dark:bg-zinc-900">
                        {{ $separator }}
                    </span>
                </div>
            </div>
        </div>
    </template>
</div>
