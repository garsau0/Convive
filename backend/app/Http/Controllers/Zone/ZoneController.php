<?php

namespace App\Http\Controllers\Zone;

use App\Http\Controllers\Controller;
use App\Http\Resources\Zone\ZoneResource;
use App\Models\Zone\UseCases\ZoneUseCases;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ZoneController extends Controller
{
    public function __construct(private ZoneUseCases $zones) {}

    public function index(): AnonymousResourceCollection
    {
        return ZoneResource::collection($this->zones->list());
    }

    // Búsqueda a mano y no route model binding: el 404 de Laravel enseñaría el nombre de la clase
    public function show(string $code): ZoneResource
    {
        $zone = $this->zones->findByCode($code);
        $this->abortIfMissing($zone);

        return new ZoneResource($zone);
    }
}
