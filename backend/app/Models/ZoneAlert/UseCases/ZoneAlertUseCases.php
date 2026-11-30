<?php

namespace App\Models\ZoneAlert\UseCases;

use App\Enums\ZoneAlertSource;
use App\Enums\ZoneAlertStatus;
use App\Models\Common\RowLock;
use App\Models\User\User;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\ZoneAlert;
use Illuminate\Support\Facades\DB;

class ZoneAlertUseCases
{
    private const GROUPING_SECONDS = 120;

    private const RELATIONS = ['zone', 'claimant'];

    /**
     * Pulsación del botón de una zona. Si en esa zona hay un aviso abierto pulsado hace menos de
     * 2 minutos, se suma al mismo aviso para que un botón aporreado no llene el panel.
     *
     * @return array{zone_alert: ZoneAlert, created: bool}
     */
    public function pulse(Zone $zone, ZoneAlertSource $source): array
    {
        return DB::transaction(fn (): array => $this->pulseInTransaction($zone, $source));
    }

    public function claim(ZoneAlert $alert, User $actor): bool
    {
        return DB::transaction(fn (): bool => $this->claimInTransaction($alert, $actor));
    }

    public function resolve(ZoneAlert $alert, User $actor, string $note): bool
    {
        return DB::transaction(fn (): bool => $this->resolveInTransaction($alert, $actor, $note));
    }

    /**
     * @return array{zone_alert: ZoneAlert, created: bool}
     */
    private function pulseInTransaction(Zone $zone, ZoneAlertSource $source): array
    {
        // Bloquea la zona para que dos pulsaciones a la vez no creen dos avisos
        RowLock::lock($zone);

        $recent = $this->recentOpenAlert($zone);

        if ($recent !== null) {
            $recent->update(['presses' => $recent->presses + 1, 'last_pressed_at' => now()]);

            return ['zone_alert' => $recent->load(self::RELATIONS), 'created' => false];
        }

        $alert = ZoneAlert::create([
            'zone_id' => $zone->id,
            'source' => $source,
            'status' => ZoneAlertStatus::Pending,
            'triggered_at' => now(),
            'presses' => 1,
            'last_pressed_at' => now(),
        ]);

        return ['zone_alert' => $alert->load(self::RELATIONS), 'created' => true];
    }

    private function claimInTransaction(ZoneAlert $alert, User $actor): bool
    {
        // La política se mira con la fila bloqueada: si dos profes pulsan a la vez, solo entra uno
        RowLock::lock($alert);
        $alert->refresh();

        if ($actor->cannot('claim', $alert)) {
            return false;
        }

        $alert->update([
            'status' => ZoneAlertStatus::OnTheWay,
            'claimed_by' => $actor->id,
            'claimed_at' => now(),
        ]);

        return true;
    }

    private function resolveInTransaction(ZoneAlert $alert, User $actor, string $note): bool
    {
        RowLock::lock($alert);
        $alert->refresh();

        if ($actor->cannot('resolve', $alert)) {
            return false;
        }

        $alert->update([
            'status' => ZoneAlertStatus::Resolved,
            'resolved_at' => now(),
            'resolution_note' => $note,
        ]);

        return true;
    }

    private function recentOpenAlert(Zone $zone): ?ZoneAlert
    {
        return ZoneAlert::query()
            ->where('zone_id', $zone->id)
            ->whereIn('status', [ZoneAlertStatus::Pending, ZoneAlertStatus::OnTheWay])
            ->where('last_pressed_at', '>=', now()->subSeconds(self::GROUPING_SECONDS))
            ->latest('id')
            ->first();
    }
}
