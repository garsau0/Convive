<?php

namespace App\Livewire\ZoneAlerts;

use App\Enums\ZoneAlertStatus;
use App\Models\ZoneAlert\UseCases\ZoneAlertUseCases;
use App\Models\ZoneAlert\ZoneAlert;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Inbox extends Component
{
    public array $resolutionNotes = [];

    public string $feedback = '';

    public string $feedbackType = 'status';

    public function mount(): void
    {
        Gate::authorize('viewAny', ZoneAlert::class);
    }

    public function claim(int $alertId, ZoneAlertUseCases $zoneAlerts): void
    {
        $alert = ZoneAlert::query()->findOrFail($alertId);
        try {
            $this->authorize('claim', $alert);
        } catch (AuthorizationException $exception) {
            if ($alert->fresh()->status !== ZoneAlertStatus::Pending) {
                $this->feedback = 'Otra persona ya ha confirmado que va.';
                $this->feedbackType = 'alert';

                return;
            }

            throw $exception;
        }

        if (! $zoneAlerts->claim($alert, auth()->user())) {
            $this->feedback = 'Otra persona ya ha confirmado que va.';
            $this->feedbackType = 'alert';

            return;
        }

        $this->feedback = 'Has confirmado que vas a atender el aviso.';
        $this->feedbackType = 'status';
    }

    public function resolve(int $alertId, ZoneAlertUseCases $zoneAlerts): void
    {
        $alert = ZoneAlert::query()->findOrFail($alertId);
        try {
            $this->authorize('resolve', $alert);
        } catch (AuthorizationException $exception) {
            if ($alert->fresh()->status !== ZoneAlertStatus::OnTheWay) {
                $this->feedback = 'El aviso ya no está en camino.';
                $this->feedbackType = 'alert';

                return;
            }

            throw $exception;
        }
        $this->validate([
            "resolutionNotes.{$alertId}" => ['required', 'string', 'max:500'],
        ], [
            "resolutionNotes.{$alertId}.required" => 'Escribe una nota breve para resolver el aviso.',
            "resolutionNotes.{$alertId}.max" => 'La nota no puede superar 500 caracteres.',
        ]);
        $note = trim($this->resolutionNotes[$alertId]);

        if ($note === '' || ! $zoneAlerts->resolve($alert, auth()->user(), $note)) {
            $this->feedback = 'El aviso cambió y no se pudo resolver. Actualiza la lista.';
            $this->feedbackType = 'alert';

            return;
        }

        unset($this->resolutionNotes[$alertId]);
        $this->feedback = 'Aviso de zona resuelto.';
        $this->feedbackType = 'status';
    }

    public function render(): View
    {
        Gate::authorize('viewAny', ZoneAlert::class);
        $alerts = ZoneAlert::query()
            ->with(['zone:id,name', 'claimant:id,name'])
            ->whereIn('status', [ZoneAlertStatus::Pending, ZoneAlertStatus::OnTheWay])
            ->orderBy('triggered_at')
            ->get();

        return view('livewire.zone-alerts.inbox', [
            'alerts' => $alerts,
            'pendingCount' => $alerts->where('status', ZoneAlertStatus::Pending)->count(),
            'onTheWayCount' => $alerts->where('status', ZoneAlertStatus::OnTheWay)->count(),
        ]);
    }
}
