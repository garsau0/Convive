<?php

namespace App\Models\HelpRequest\UseCases;

use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use App\Enums\HelpStatus;
use App\Models\Common\RowLock;
use App\Models\HelpRequest\HelpRequest;
use App\Models\ScheduleSlot\UseCases\ScheduleSlotUseCases;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\Zone\UseCases\ZoneUseCases;
use App\Models\Zone\Zone;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class HelpRequestUseCases
{
    private const RELATIONS = ['zone', 'targetUser', 'responder'];

    public function __construct(
        private ZoneUseCases $zones,
        private ScheduleSlotUseCases $schedule,
    ) {}

    /**
     * Si el alumno ya tiene una petición abierta no se crea otra: se devuelve esa, subiendo el
     * nivel si el nuevo es mayor. Así, pulsar varias veces no llena de avisos al profesorado.
     *
     * @return array{help_request: HelpRequest, created: bool}
     */
    public function request(Student $student, HelpLevel $level, ?string $zoneCode, ?int $targetUserId, HelpSource $source): array
    {
        return DB::transaction(fn (): array => $this->requestInTransaction($student, $level, $zoneCode, $targetUserId, $source));
    }

    public function active(Student $student): ?HelpRequest
    {
        return $this->openRequestOf($student)?->load(self::RELATIONS);
    }

    public function findForStudent(Student $student, int $id): ?HelpRequest
    {
        return $student->helpRequests()->whereKey($id)->first()?->load(self::RELATIONS);
    }

    public function cancel(HelpRequest $helpRequest): HelpRequest
    {
        $helpRequest->update([
            'status' => HelpStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        return $helpRequest->load(self::RELATIONS);
    }

    public function claim(HelpRequest $helpRequest, User $responder): bool
    {
        return DB::transaction(fn (): bool => $this->claimInTransaction($helpRequest, $responder));
    }

    public function resolve(HelpRequest $helpRequest, string $note): bool
    {
        return DB::transaction(fn (): bool => $this->resolveInTransaction($helpRequest, $note));
    }

    /**
     * "Deshacer" en el panel. Solo vale si la petición sigue tal cual se resolvió (misma hora y
     * misma nota) y el alumno no ha pedido ayuda otra vez entretanto.
     */
    public function undoResolution(HelpRequest $helpRequest, User $user, CarbonInterface $resolvedAt, ?string $resolutionNote): bool
    {
        return DB::transaction(fn (): bool => $this->undoResolutionInTransaction($helpRequest, $user, $resolvedAt, $resolutionNote));
    }

    /**
     * @return array{help_request: HelpRequest, created: bool}
     */
    private function requestInTransaction(Student $student, HelpLevel $level, ?string $zoneCode, ?int $targetUserId, HelpSource $source): array
    {
        // Bloquea al alumno para que dos pulsaciones a la vez no creen dos peticiones
        RowLock::lock($student);

        $open = $this->openRequestOf($student);

        if ($open !== null) {
            return ['help_request' => $this->escalate($open, $level, $zoneCode), 'created' => false];
        }

        $helpRequest = $student->helpRequests()->create([
            'level' => $level,
            'status' => HelpStatus::Sent,
            'source' => $source,
            'zone_id' => $this->zoneFor($student, $zoneCode)?->id,
            'target_user_id' => $targetUserId,
        ]);

        return ['help_request' => $helpRequest->load(self::RELATIONS), 'created' => true];
    }

    // Las políticas se miran con la fila bloqueada: si dos profes pulsan a la vez, solo entra uno
    private function claimInTransaction(HelpRequest $helpRequest, User $responder): bool
    {
        RowLock::lock($helpRequest);
        $helpRequest->refresh();

        if ($responder->cannot('claim', $helpRequest)) {
            return false;
        }

        $helpRequest->update([
            'status' => HelpStatus::OnTheWay,
            'responder_user_id' => $responder->id,
            'seen_at' => $helpRequest->seen_at ?? now(),
            'on_the_way_at' => now(),
        ]);

        return true;
    }

    private function resolveInTransaction(HelpRequest $helpRequest, string $note): bool
    {
        RowLock::lock($helpRequest);
        $helpRequest->refresh();

        if ($helpRequest->status !== HelpStatus::OnTheWay) {
            return false;
        }

        $helpRequest->update([
            'status' => HelpStatus::Resolved,
            'resolved_at' => now(),
            'resolution_note' => $note,
        ]);

        return true;
    }

    private function undoResolutionInTransaction(HelpRequest $helpRequest, User $user, CarbonInterface $resolvedAt, ?string $resolutionNote): bool
    {
        RowLock::lock($helpRequest->student);
        RowLock::lock($helpRequest);
        $helpRequest->refresh();

        if (! $this->isUnchangedSinceResolved($helpRequest, $resolvedAt, $resolutionNote)
            || $user->cannot('undoResolution', $helpRequest)
            || $this->openRequestOf($helpRequest->student) !== null) {
            return false;
        }

        $helpRequest->update([
            'status' => HelpStatus::OnTheWay,
            'resolved_at' => null,
            'resolution_note' => null,
        ]);

        return true;
    }

    private function isUnchangedSinceResolved(HelpRequest $helpRequest, CarbonInterface $resolvedAt, ?string $resolutionNote): bool
    {
        return $helpRequest->resolved_at?->equalTo($resolvedAt) === true
            && $helpRequest->resolution_note === $resolutionNote;
    }

    private function escalate(HelpRequest $open, HelpLevel $level, ?string $zoneCode): HelpRequest
    {
        if ($level->isHigherThan($open->level)) {
            $open->level = $level;
        }

        if ($zoneCode !== null) {
            $open->zone_id = $this->zones->findByCode($zoneCode)?->id;
        }

        $open->save();

        return $open->load(self::RELATIONS);
    }

    private function zoneFor(Student $student, ?string $zoneCode): ?Zone
    {
        if ($zoneCode !== null) {
            return $this->zones->findByCode($zoneCode);
        }

        return $this->schedule->zoneAt($student, now());
    }

    private function openRequestOf(Student $student): ?HelpRequest
    {
        return $student->helpRequests()
            ->whereIn('status', HelpStatus::open())
            ->latest('id')
            ->first();
    }
}
