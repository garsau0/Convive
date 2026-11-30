@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-green-600']) }}>
        @php
            $statusMessages = [
                'verification-link-sent' => 'Te hemos enviado un nuevo enlace de verificación.',
                'passwords.sent' => 'Si la cuenta puede recibir mensajes, enviaremos un enlace.',
                'password-reset' => 'La contraseña se ha restablecido.',
                'profile-updated' => 'Perfil actualizado.',
                'password-updated' => 'Contraseña actualizada.',
            ];
        @endphp
        {{ $statusMessages[$status] ?? $status }}
    </div>
@endif
