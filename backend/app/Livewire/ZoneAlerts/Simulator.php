<?php

namespace App\Livewire\ZoneAlerts;

use App\Enums\ZoneAlertSource;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\UseCases\ZoneAlertUseCases;
use App\Models\ZoneAlert\ZoneAlert;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class Simulator extends Component
{
    private const PULSES_PER_MINUTE = 10;

    public string $feedback = '';

    public string $feedbackType = 'status';

    public function mount(): void
    {
        $this->authorize('create', ZoneAlert::class);
    }

    public function pulse(int $zoneId, ZoneAlertUseCases $zoneAlerts): void
    {
        $this->authorize('create', ZoneAlert::class);
        $zone = Zone::query()->findOrFail($zoneId);

        if ($this->tooManyPulses()) {
            $this->feedback = 'Has enviado varios avisos. Espera un minuto antes de probar otra vez.';
            $this->feedbackType = 'alert';

            return;
        }

        $result = $zoneAlerts->pulse($zone, ZoneAlertSource::Panel);
        $alert = $result['zone_alert'];
        $state = match ($alert->status->value) {
            'pending' => 'Pendiente',
            'on_the_way' => 'En camino',
            'resolved' => 'Resuelto',
            default => 'Estado actual: '.$alert->status->value,
        };
        $outcome = $result['created']
            ? 'Aviso creado para el panel.'
            : 'No se ha creado otro aviso: ya había uno reciente para esta zona.';
        $this->feedback = "{$outcome} Zona: {$alert->zone->name}. Estado: {$state}. Hora: {$alert->triggered_at->timezone(config('app.school_timezone'))->format('H:i')}.";
        $this->feedbackType = 'status';
    }

    public function render(): View
    {
        return view('livewire.zone-alerts.simulator', [
            'zones' => Zone::query()->orderBy('name')->get(['id', 'name', 'pictogram_url']),
        ])->layout('layouts.app.sidebar', ['title' => 'Simulador de aviso por zona']);
    }

    private function tooManyPulses(): bool
    {
        $key = 'zone-alert-panel:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, self::PULSES_PER_MINUTE)) {
            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }
}
