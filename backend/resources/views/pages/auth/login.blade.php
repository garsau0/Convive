<x-layouts::auth title="Iniciar sesión">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Iniciar sesión" description="Accede a Convive." />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="email"
                label="Correo electrónico"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nombre@centro.es"
            />

            <div>
                <flux:input
                    name="password"
                    label="Contraseña"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Escribe tu contraseña"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="mt-2 inline-block text-sm" :href="route('password.request')" wire:navigate>
                        ¿Has olvidado la contraseña?
                    </flux:link>
                @endif
            </div>

            <flux:checkbox name="remember" label="Mantener sesión iniciada" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    Iniciar sesión
                </flux:button>
            </div>
        </form>

        <div class="text-base">
            <span>¿No tienes una cuenta?</span>
            <flux:link :href="route('register')" wire:navigate>Regístrate</flux:link>
        </div>
    </div>
</x-layouts::auth>
