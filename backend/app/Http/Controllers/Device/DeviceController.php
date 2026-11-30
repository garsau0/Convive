<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\PairDeviceRequest;
use App\Http\Resources\Device\PairResource;
use App\Models\Device\UseCases\DeviceUseCases;
use App\Models\PairingCode\UseCases\PairingCodeUseCases;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DeviceController extends Controller
{
    public function __construct(
        private PairingCodeUseCases $pairingCodes,
        private DeviceUseCases $devices,
    ) {}

    public function pair(PairDeviceRequest $request): JsonResponse
    {
        $paired = $this->pairingCodes->pair(
            $request->validated('pairing_code'),
            $request->validated('device_name'),
        );

        return (new PairResource($paired))->response()->setStatusCode(201);
    }

    public function unpair(Request $request): Response
    {
        $this->devices->unpair($request->user()->currentAccessToken());

        return response()->noContent();
    }
}
