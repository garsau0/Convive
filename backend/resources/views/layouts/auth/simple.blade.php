<!DOCTYPE html>
<html lang="es">
    <head>
        @include('partials.head')
    </head>
    <body class="auth-shell">
        <main class="auth-panel">
            <div class="w-full">
                <a href="{{ route('home') }}" class="auth-brand" wire:navigate>
                    <x-convive-symbol />
                    <span>Convive</span>
                </a>
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
