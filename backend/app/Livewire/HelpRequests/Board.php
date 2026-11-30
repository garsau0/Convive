<?php

namespace App\Livewire\HelpRequests;

use App\Enums\HelpSource;
use App\Enums\HelpStatus;
use App\Enums\ZoneAlertStatus;
use App\Models\HelpRequest\HelpRequest;
use App\Models\HelpRequest\UseCases\HelpRequestUseCases;
use App\Models\ZoneAlert\UseCases\ZoneAlertUseCases;
use App\Models\ZoneAlert\ZoneAlert;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class Board extends Component
{
    #[Locked]
    public array $pendingNotices = [];

    #[Locked]
    public array $onTheWayNotices = [];

    #[Locked]
    public array $resolvedHistory = [];

    #[Locked]
    public array $knownRequestIds = [];

    #[Locked]
    public bool $canViewResolvedToday = false;

    #[Locked]
    public bool $hasLoadedBoard = false;

    public array $resolutionNotes = [];

    public string $refreshStatus = '';

    public string $feedback = '';

    public string $feedbackType = 'status';

    public string $refreshError = '';

    public bool $muted = false;

    #[Locked]
    public ?int $undoRequestId = null;

    #[Locked]
    public ?string $undoResolvedAt = null;

    #[Locked]
    public ?string $undoResolutionNote = null;

    public function mount(): void
    {
        $this->refreshBoard();
    }

    public function refreshBoard(bool $manual = false): void
    {
        try {
            Gate::authorize('viewAny', HelpRequest::class);

            $pendingRequests = HelpRequest::query()
                ->with(['student:id,display_name,group', 'zone:id,name,pictogram_url', 'responder:id,name'])
                ->whereIn('status', [HelpStatus::Sent, HelpStatus::Seen])
                ->orderBy('created_at')
                ->get()
                ->map(fn (HelpRequest $request): array => $this->noticeData($request))
                ->all();

            $onTheWayRequests = HelpRequest::query()
                ->with(['student:id,display_name,group', 'zone:id,name,pictogram_url', 'responder:id,name'])
                ->where('status', HelpStatus::OnTheWay)
                ->orderBy('on_the_way_at')
                ->get()
                ->map(fn (HelpRequest $request): array => $this->noticeData($request))
                ->all();

            $this->canViewResolvedToday = Gate::allows('viewResolvedToday', HelpRequest::class);
            Gate::authorize('viewAny', ZoneAlert::class);
            $zoneAlerts = ZoneAlert::query()
                ->with(['zone:id,name', 'claimant:id,name'])
                ->whereIn('status', [ZoneAlertStatus::Pending, ZoneAlertStatus::OnTheWay])
                ->get()
                ->map(fn (ZoneAlert $alert): array => $this->zoneAlertData($alert));
            $pending = $this->orderNotices([
                ...$pendingRequests,
                ...$zoneAlerts->where('status', ZoneAlertStatus::Pending->value)->all(),
            ]);
            $onTheWay = $this->orderNotices([
                ...$onTheWayRequests,
                ...$zoneAlerts->where('status', ZoneAlertStatus::OnTheWay->value)->all(),
            ]);
            $resolvedHistory = $this->orderHistory([
                ...($this->canViewResolvedToday ? $this->helpRequestHistoryToday() : []),
                ...$this->zoneAlertHistoryToday(),
            ]);

            $openNotices = [...$pending, ...$onTheWay];
            $currentIds = array_map(fn (array $notice): string => $notice['source'].'-'.$notice['id'], $openNotices);
            $newNotices = $this->hasLoadedBoard
                ? array_values(array_filter($openNotices, fn (array $notice): bool => ! in_array($notice['source'].'-'.$notice['id'], $this->knownRequestIds, true)))
                : [];

            $wasUnavailable = $this->refreshError !== '';
            $this->pendingNotices = $pending;
            $this->onTheWayNotices = $onTheWay;
            $this->resolvedHistory = $resolvedHistory;
            $historyIds = array_map(fn (array $notice): string => $notice['source'].'-'.$notice['id'], $resolvedHistory);
            $this->knownRequestIds = array_values(array_unique([...$this->knownRequestIds, ...$currentIds, ...$historyIds]));
            $this->hasLoadedBoard = true;
            $this->refreshError = '';
            if ($wasUnavailable) {
                $this->refreshStatus = $manual ? '' : 'Se ha recuperado la actualización de avisos.';
            }
            $this->announceNewRequests($newNotices);
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (Throwable) {
            if ($this->refreshError === '' && ! $manual) {
                $this->refreshStatus = 'No se pudieron actualizar los avisos. La información puede estar desactualizada.';
            } elseif ($manual) {
                $this->refreshStatus = '';
            }
            $this->refreshError = 'No se pudieron actualizar los avisos. La información puede estar desactualizada.';
        }
    }

    public function refreshManually(): void
    {
        $this->refreshBoard(manual: true);
        $this->feedbackType = $this->refreshError === '' ? 'status' : 'alert';
        $this->feedback = $this->refreshError === ''
            ? 'Avisos actualizados.'
            : 'No se pudieron actualizar los avisos. Puedes volver a intentarlo.';
    }

    public function claim(int $requestId, HelpRequestUseCases $helpRequests): void
    {
        $request = HelpRequest::query()->findOrFail($requestId);

        try {
            $this->authorize('claim', $request);
        } catch (AuthorizationException $exception) {
            if ($request->fresh()->status === HelpStatus::OnTheWay) {
                $this->feedback = 'Este aviso ya lo ha atendido otro profesor.';
                $this->feedbackType = 'status';
                $this->refreshBoard();

                return;
            }

            throw $exception;
        }

        if (! $helpRequests->claim($request, auth()->user())) {
            $this->feedback = $request->fresh()->status === HelpStatus::OnTheWay
                ? 'Este aviso ya lo ha atendido otro profesor.'
                : 'El aviso ya no está disponible.';
            $this->feedbackType = 'status';
            $this->refreshBoard();

            return;
        }

        $this->feedback = 'Has confirmado que vas a atender el aviso.';
        $this->feedbackType = 'status';
        $this->refreshBoard();
    }

    public function resolve(int $requestId, HelpRequestUseCases $helpRequests): void
    {
        $request = HelpRequest::query()->findOrFail($requestId);
        $this->authorize('resolve', $request);
        $this->validate([
            "resolutionNotes.{$requestId}" => ['required', 'string', 'max:500'],
        ], [
            "resolutionNotes.{$requestId}.required" => 'Escribe una nota breve para resolver el aviso.',
            "resolutionNotes.{$requestId}.max" => 'La nota no puede superar 500 caracteres.',
        ]);

        $submittedNote = $this->resolutionNotes[$requestId];
        $note = trim($submittedNote);

        if ($note === '' || ! $helpRequests->resolve($request, $note)) {
            $this->feedback = 'El aviso cambió y no se pudo resolver. Actualiza la lista.';
            $this->feedbackType = 'alert';
            $this->refreshBoard();

            return;
        }

        $resolved = $request->fresh();
        $this->undoRequestId = $resolved->id;
        $this->undoResolvedAt = $resolved->resolved_at?->toISOString();
        $this->undoResolutionNote = $resolved->resolution_note;
        unset($this->resolutionNotes[$requestId]);
        $this->feedback = 'Aviso resuelto.';
        $this->feedbackType = 'status';
        $this->refreshBoard();
        $this->dispatch('resolution-confirmed', key: 'individual-'.$requestId, note: $submittedNote);
    }

    public function undoResolution(HelpRequestUseCases $helpRequests): void
    {
        if ($this->undoRequestId === null || $this->undoResolvedAt === null) {
            return;
        }

        $request = HelpRequest::query()->findOrFail($this->undoRequestId);
        $this->authorize('undoResolution', $request);

        if (! $helpRequests->undoResolution(
            $request,
            auth()->user(),
            CarbonImmutable::parse($this->undoResolvedAt),
            $this->undoResolutionNote,
        )) {
            $this->feedback = 'No se pudo deshacer. El aviso o su estado han cambiado.';
            $this->feedbackType = 'alert';
            $this->refreshBoard();

            return;
        }

        $this->undoRequestId = null;
        $this->undoResolvedAt = null;
        $this->undoResolutionNote = null;
        $this->feedback = 'La resolución se ha deshecho.';
        $this->feedbackType = 'status';
        $this->refreshBoard();
    }

    public function claimZoneAlert(int $alertId, ZoneAlertUseCases $zoneAlerts): void
    {
        $alert = ZoneAlert::query()->findOrFail($alertId);
        try {
            $this->authorize('claim', $alert);
        } catch (AuthorizationException $exception) {
            if ($alert->fresh()->status !== ZoneAlertStatus::Pending) {
                $this->feedback = 'Otra persona ya ha confirmado que va.';
                $this->feedbackType = 'status';
                $this->refreshBoard();

                return;
            }

            throw $exception;
        }

        if (! $zoneAlerts->claim($alert, auth()->user())) {
            $this->feedback = 'Otra persona ya ha confirmado que va.';
            $this->feedbackType = 'status';
            $this->refreshBoard();

            return;
        }

        $this->feedback = 'Has confirmado que vas a atender el aviso.';
        $this->feedbackType = 'status';
        $this->refreshBoard();
    }

    public function resolveZoneAlert(int $alertId, ZoneAlertUseCases $zoneAlerts): void
    {
        $alert = ZoneAlert::query()->findOrFail($alertId);
        $this->authorize('resolve', $alert);
        $this->validate([
            "resolutionNotes.zone.{$alertId}" => ['required', 'string', 'max:500'],
        ], [
            "resolutionNotes.zone.{$alertId}.required" => 'Escribe una nota breve para resolver el aviso.',
            "resolutionNotes.zone.{$alertId}.max" => 'La nota no puede superar 500 caracteres.',
        ]);

        $submittedNote = $this->resolutionNotes['zone'][$alertId];
        $note = trim($submittedNote);

        if ($note === '' || ! $zoneAlerts->resolve($alert, auth()->user(), $note)) {
            $this->feedback = 'El aviso cambió y no se pudo resolver. Actualiza la lista.';
            $this->feedbackType = 'alert';
            $this->refreshBoard();

            return;
        }

        unset($this->resolutionNotes['zone'][$alertId]);
        $this->feedback = 'Aviso de zona resuelto.';
        $this->feedbackType = 'status';
        $this->refreshBoard();
        $this->dispatch('resolution-confirmed', key: 'zone-'.$alertId, note: $submittedNote);
    }

    public function render(): View
    {
        return view('livewire.help-requests.board', [
            'pendingCount' => count($this->pendingNotices),
            'onTheWayCount' => count($this->onTheWayNotices),
            'resolvedTodayCount' => count(array_filter(
                $this->resolvedHistory,
                fn (array $notice): bool => $notice['status'] === HelpStatus::Resolved->value,
            )),
        ])->layout('layouts.app.sidebar', ['title' => 'Avisos']);
    }

    private function helpRequestHistoryToday(): array
    {
        $startOfDay = CarbonImmutable::now(config('app.school_timezone'))->startOfDay()->utc();
        $endOfDay = $startOfDay->addDay();

        return HelpRequest::query()
            ->with(['student:id,display_name,group', 'zone:id,name,pictogram_url', 'responder:id,name'])
            ->whereIn('status', [HelpStatus::Resolved, HelpStatus::Cancelled])
            ->where(fn ($query) => $query
                ->where(fn ($resolved) => $this->closedBetween($resolved, HelpStatus::Resolved, 'resolved_at', $startOfDay, $endOfDay))
                ->orWhere(fn ($cancelled) => $this->closedBetween($cancelled, HelpStatus::Cancelled, 'cancelled_at', $startOfDay, $endOfDay)))
            ->get()
            ->map(fn (HelpRequest $request): array => $this->helpRequestHistoryData($request))
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return list<array<string, mixed>>
     */
    private function orderHistory(array $entries): array
    {
        usort($entries, fn (array $first, array $second): int => strcmp($second['finished_at'], $first['finished_at']));

        return $entries;
    }

    /**
     * @return array<string, mixed>
     */
    private function helpRequestHistoryData(HelpRequest $request): array
    {
        $finishedAt = $request->status === HelpStatus::Resolved
            ? $request->resolved_at
            : $request->cancelled_at;

        return [
            'source' => 'individual',
            'id' => $request->id,
            'status' => $request->status->value,
            'status_label' => $request->status === HelpStatus::Resolved ? 'Resuelto' : 'Cancelado',
            'source_label' => $request->source === HelpSource::Button ? 'Petición individual · pulsera' : 'Petición individual',
            'student' => $request->student->display_name,
            'group' => $request->student->group,
            'zone' => $request->zone?->name,
            'location_label' => $request->zone
                ? 'Ubicación no confirmada · zona asociada: '.$request->zone->name
                : 'Ubicación no confirmada',
            'finished_at' => $finishedAt->toISOString(),
            'time' => $finishedAt->timezone(config('app.school_timezone'))->format('H:i'),
            'created_at_iso' => $request->created_at->toISOString(),
            'created_at' => $request->created_at->timezone(config('app.school_timezone'))->format('d/m/Y H:i'),
            'responder' => $request->responder?->name,
            'note' => $request->status === HelpStatus::Resolved ? $request->resolution_note : null,
        ];
    }

    /**
     * Los avisos más antiguos aparecen primero.
     *
     * @param  list<array<string, mixed>>  $notices
     * @return list<array<string, mixed>>
     */
    private function orderNotices(array $notices): array
    {
        usort($notices, $this->compareNotices(...));

        return $notices;
    }

    private function compareNotices(array $first, array $second): int
    {
        return strcmp($first['sort_at'], $second['sort_at']);
    }

    /**
     * @return array<string, mixed>
     */
    private function zoneAlertData(ZoneAlert $alert): array
    {
        return [
            'source' => 'zone',
            'id' => $alert->id,
            'status' => $alert->status->value,
            'level' => 'zone',
            'level_label' => 'Presencia adulta',
            'student' => null,
            'group' => null,
            'zone' => $alert->zone->name,
            'created_at' => $alert->triggered_at->timezone(config('app.school_timezone'))->format('d/m/Y H:i'),
            'created_at_iso' => $alert->triggered_at->toISOString(),
            'presses' => $alert->presses,
            'sort_at' => ($alert->claimed_at ?? $alert->triggered_at)->toISOString(),
            'responder' => $alert->claimant?->name,
            'resolved_at' => null,
            'can_resolve' => Gate::allows('resolve', $alert),
        ];
    }

    /**
     * @return list<array{id: int, zone: string, resolved_at: string, claimant: ?string, note: ?string}>
     */
    private function closedBetween($query, HelpStatus $status, string $column, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->where('status', $status)->where($column, '>=', $from)->where($column, '<', $to);
    }

    private function zoneAlertHistoryToday(): array
    {
        $startOfDay = CarbonImmutable::now(config('app.school_timezone'))->startOfDay()->utc();
        $endOfDay = $startOfDay->addDay();

        return ZoneAlert::query()
            ->with(['zone:id,name', 'claimant:id,name'])
            ->where('status', ZoneAlertStatus::Resolved)
            ->where('resolved_at', '>=', $startOfDay)
            ->where('resolved_at', '<', $endOfDay)
            ->orderByDesc('resolved_at')
            ->get()
            ->map(fn (ZoneAlert $alert): array => [
                'source' => 'zone',
                'id' => $alert->id,
                'status' => $alert->status->value,
                'status_label' => 'Resuelto',
                'source_label' => 'Pulsador de zona',
                'zone' => $alert->zone->name,
                'finished_at' => $alert->resolved_at?->toISOString() ?? '',
                'time' => $alert->resolved_at?->timezone(config('app.school_timezone'))->format('H:i') ?? '',
                'created_at_iso' => $alert->triggered_at->toISOString(),
                'created_at' => $alert->triggered_at->timezone(config('app.school_timezone'))->format('d/m/Y H:i'),
                'presses' => $alert->presses,
                'responder' => $alert->claimant?->name,
                'note' => $alert->resolution_note,
            ])
            ->all();
    }

    /**
     * @return array{source: string, id: int, status: string, level: string, level_label: string, student: string, group: string, zone: ?string, created_at: string, sort_at: string, responder: ?string, resolved_at: ?string, can_resolve: bool}
     */
    private function noticeData(HelpRequest $request): array
    {
        return [
            'source' => 'individual',
            'id' => $request->id,
            'status' => $request->status->value,
            'source_label' => $request->source === HelpSource::Button ? 'Pulsera' : 'Petición individual',
            'level' => $request->level->value,
            'level_label' => 'Solicitud de ayuda',
            'student' => $request->student->display_name,
            'group' => $request->student->group,
            'zone' => $request->zone?->name,
            'location_label' => $request->zone
                ? 'Ubicación no confirmada · zona asociada: '.$request->zone->name
                : 'Ubicación no confirmada',
            'created_at' => $request->created_at->timezone(config('app.school_timezone'))->format('d/m/Y H:i'),
            'created_at_iso' => $request->created_at->toISOString(),
            'sort_at' => ($request->on_the_way_at ?? $request->created_at)->toISOString(),
            'responder' => $request->responder?->name,
            'resolved_at' => $request->resolved_at?->timezone(config('app.school_timezone'))->format('H:i'),
            'can_resolve' => Gate::allows('resolve', $request),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $newNotices
     */
    private function announceNewRequests(array $newNotices): void
    {
        if ($newNotices === []) {
            return;
        }

        $message = count($newNotices) === 1
            ? ($newNotices[0]['source'] === 'individual' ? 'Hay una nueva petición de ayuda.' : 'Hay un nuevo aviso de zona.')
            : 'Hay '.count($newNotices).' avisos nuevos.';
        $this->dispatch('new-notices', message: $message);
    }
}
