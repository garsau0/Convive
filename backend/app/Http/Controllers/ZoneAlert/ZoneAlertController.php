<?php

namespace App\Http\Controllers\ZoneAlert;

use App\Enums\ZoneAlertSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\ZoneAlert\CreateZoneAlertRequest;
use App\Http\Resources\ZoneAlert\ZoneAlertResource;
use App\Models\Zone\UseCases\ZoneUseCases;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\UseCases\ZoneAlertUseCases;
use Illuminate\Http\JsonResponse;

class ZoneAlertController extends Controller
{
    public function __construct(
        private ZoneUseCases $zones,
        private ZoneAlertUseCases $zoneAlerts,
    ) {}

    public function store(CreateZoneAlertRequest $request): JsonResponse
    {
        $zone = $this->zones->findByCode($request->validated('zone_code'));
        $this->abortIfMissing($zone);
        abort_unless($this->zones->acceptsAlertKey($zone, $request->header('X-Zone-Key')), 401, 'La clave de la zona no es válida.');

        return $this->pulse($zone);
    }

    public function demoZones(): JsonResponse
    {
        abort_unless(config('demo.zone_alerts_enabled') === true, 404);

        return response()->json([
            'data' => $this->zones->list()->map(static fn (Zone $zone): array => [
                'code' => $zone->code,
                'name' => $zone->name,
            ]),
        ])->header('Cache-Control', 'no-store');
    }

    public function storeDemo(CreateZoneAlertRequest $request): JsonResponse
    {
        abort_unless(config('demo.zone_alerts_enabled') === true, 404);
        // La cabecera obliga a una comprobación CORS en el navegador si el origen es distinto.
        abort_unless($request->isJson() && $request->header('X-Convive-Demo') === 'zone-alert', 403);

        $zone = $this->zones->findByCode($request->validated('zone_code'));
        $this->abortIfMissing($zone);

        return $this->pulse($zone);
    }

    private function pulse(Zone $zone): JsonResponse
    {
        $result = $this->zoneAlerts->pulse($zone, ZoneAlertSource::Button);

        return (new ZoneAlertResource($result['zone_alert']))
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }
}
