<section wire:poll.10s aria-labelledby="zone-alerts-heading" class="space-y-5">
    <header class="space-y-2">
        <h2 id="zone-alerts-heading" class="text-2xl font-bold">Avisos de zona</h2>
        <p>{{ $pendingCount }} pendientes · {{ $onTheWayCount }} en camino</p>
    </header>

    @if ($feedback !== '')
        <p role="{{ $feedbackType === 'alert' ? 'alert' : 'status' }}" aria-live="polite" class="rounded-xl border p-4">
            {{ $feedback }}
        </p>
    @endif

    @forelse ($alerts as $alert)
        <article wire:key="zone-alert-{{ $alert->id }}" class="space-y-3 rounded-2xl border p-5">
            <h3 class="text-xl font-semibold">{{ $alert->zone->name }}</h3>
            <p>
                @if ($alert->status === \App\Enums\ZoneAlertStatus::Pending)
                    Pendiente
                @else
                    En camino: {{ $alert->claimant?->name ?? 'persona adulta' }}
                @endif
                · {{ $alert->source === \App\Enums\ZoneAlertSource::Panel ? 'Aviso de demostración' : 'Botón de la zona' }}
            </p>
            <p>Hora: {{ $alert->triggered_at->timezone(config('app.school_timezone'))->format('H:i') }}</p>

            @if ($alert->status === \App\Enums\ZoneAlertStatus::Pending)
                <button type="button" wire:click="claim({{ $alert->id }})" class="min-h-12 rounded-xl border px-5 py-3 font-semibold">
                    Voy yo
                </button>
            @else
                <label for="zone-alert-note-{{ $alert->id }}" class="block font-semibold">Nota breve de atención</label>
                <textarea
                    id="zone-alert-note-{{ $alert->id }}"
                    wire:model="resolutionNotes.{{ $alert->id }}"
                    maxlength="500"
                    required
                    class="min-h-24 w-full rounded-xl border p-3"
                ></textarea>
                @error("resolutionNotes.{$alert->id}")
                    <p role="alert">{{ $message }}</p>
                @enderror
                <button type="button" wire:click="resolve({{ $alert->id }})" class="min-h-12 rounded-xl border px-5 py-3 font-semibold">
                    Resolver aviso
                </button>
            @endif
        </article>
    @empty
        <p>No hay avisos de zona pendientes.</p>
    @endforelse
</section>
