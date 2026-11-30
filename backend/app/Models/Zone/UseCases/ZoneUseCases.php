<?php

namespace App\Models\Zone\UseCases;

use App\Models\Common\KeyedHash;
use App\Models\Zone\Zone;
use Illuminate\Database\Eloquent\Collection;

class ZoneUseCases
{
    /**
     * @return Collection<int, Zone>
     */
    public function list(): Collection
    {
        return Zone::query()->orderBy('name')->get();
    }

    public function findByCode(string $code): ?Zone
    {
        return Zone::query()->where('code', $code)->first();
    }

    // La clave la pone coordinación al instalar el botón; solo se guarda su hash
    public function setAlertKey(Zone $zone, string $key): void
    {
        $zone->update(['alert_key_hash' => KeyedHash::of($key)]);
    }

    public function acceptsAlertKey(Zone $zone, ?string $key): bool
    {
        return $key !== null && KeyedHash::matches($zone->alert_key_hash, $key);
    }
}
