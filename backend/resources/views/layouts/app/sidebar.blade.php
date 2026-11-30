<!DOCTYPE html>
<html lang="es">
    <head>
        @include('partials.head', ['loadFonts' => false])
    </head>
    <body class="dashboard-shell">
        <a class="skip-link" href="#main-content">Saltar al contenido</a>

        <div class="app-frame">
            <aside class="app-sidebar" aria-label="Panel del profesorado">
                <a class="product-name" href="{{ route('dashboard') }}" wire:navigate>
                    <x-convive-symbol />
                    <span>Convive</span>
                </a>

                <nav class="primary-navigation" aria-label="Navegación principal">
                    <a
                        class="navigation-link"
                        href="{{ route('dashboard') }}"
                        @if (request()->routeIs('dashboard')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="bell" /> Avisos
                    </a>
                    <a
                        class="navigation-link"
                        href="{{ route('students.index') }}"
                        @if (request()->routeIs('students.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="users-round" /> Alumnado
                    </a>
                    <a
                        class="navigation-link"
                        href="{{ route('incidents.create') }}"
                        @if (request()->routeIs('incidents.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="clipboard-plus" /> Registrar incidencia
                    </a>
                    <a
                        class="navigation-link"
                        href="{{ route('zones.index') }}"
                        @if (request()->routeIs('zones.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="map-pin" /> Zonas
                    </a>
                    @if (auth()->user()->isCoordinator())
                        <a
                            class="navigation-link"
                            href="{{ route('witness-reports.index') }}"
                            @if (request()->routeIs('witness-reports.*')) aria-current="page" @endif
                            wire:navigate
                        >
                            <x-lucide name="message-square-text" /> Testigos
                        </a>
                    @endif
                    <a
                        class="navigation-link"
                        href="{{ route('aules.overview') }}"
                        @if (request()->routeIs('aules.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="school" /> Aules
                    </a>
                </nav>

                <div class="account-area">
                    <a class="account-identity account-link" href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*', 'security.*', 'appearance.*')) aria-current="page" @endif wire:navigate>
                        <x-lucide name="circle-user-round" />
                        <div>
                            <p class="account-name">{{ auth()->user()->name }}</p>
                            <p class="account-role">{{ auth()->user()->isCoordinator() ? 'Coordinación' : 'Profesorado' }}</p>
                            <span class="sr-only">Ir al perfil</span>
                        </div>
                    </a>

                    <div class="account-actions">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="account-link logout-button" type="submit">
                            <x-lucide name="log-out" /> Cerrar sesión
                        </button>
                    </form>
                    </div>
                </div>
            </aside>

            <div class="main-column">
                <header class="mobile-header">
                    <a class="product-name" href="{{ route('dashboard') }}" wire:navigate>
                        <x-convive-symbol />
                        <span>Convive</span>
                    </a>
                    <div class="mobile-account">
                        <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*', 'security.*', 'appearance.*')) aria-current="page" @endif wire:navigate><x-lucide name="circle-user-round" /> {{ auth()->user()->name }} <span class="sr-only">Ir al perfil</span></a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><x-lucide name="log-out" /> Cerrar sesión</button>
                        </form>
                    </div>
                </header>

                <nav class="mobile-navigation" aria-label="Navegación principal">
                    <a
                        class="navigation-link"
                        href="{{ route('dashboard') }}"
                        @if (request()->routeIs('dashboard')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="bell" /> Avisos
                    </a>
                    <a
                        class="navigation-link"
                        href="{{ route('students.index') }}"
                        @if (request()->routeIs('students.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="users-round" /> Alumnado
                    </a>
                    <a
                        class="navigation-link"
                        href="{{ route('incidents.create') }}"
                        @if (request()->routeIs('incidents.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="clipboard-plus" /> Registrar incidencia
                    </a>
                    <a
                        class="navigation-link"
                        href="{{ route('zones.index') }}"
                        @if (request()->routeIs('zones.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="map-pin" /> Zonas
                    </a>
                    @if (auth()->user()->isCoordinator())
                        <a
                            class="navigation-link"
                            href="{{ route('witness-reports.index') }}"
                            @if (request()->routeIs('witness-reports.*')) aria-current="page" @endif
                            wire:navigate
                        >
                            <x-lucide name="message-square-text" /> Testigos
                        </a>
                    @endif
                    <a
                        class="navigation-link"
                        href="{{ route('aules.overview') }}"
                        @if (request()->routeIs('aules.*')) aria-current="page" @endif
                        wire:navigate
                    >
                        <x-lucide name="school" /> Aules
                    </a>
                </nav>

                <main id="main-content" class="main-content" tabindex="-1">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
