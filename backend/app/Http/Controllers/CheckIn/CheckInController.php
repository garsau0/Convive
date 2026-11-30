<?php

namespace App\Http\Controllers\CheckIn;

use App\Enums\Emotion;
use App\Enums\Moment;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIn\CreateCheckInRequest;
use App\Http\Resources\CheckIn\CheckInResource;
use App\Models\CheckIn\UseCases\CheckInUseCases;
use Illuminate\Http\JsonResponse;

class CheckInController extends Controller
{
    public function __construct(private CheckInUseCases $checkIns) {}

    public function store(CreateCheckInRequest $request): JsonResponse
    {
        $checkIn = $this->checkIns->record(
            $request->user(),
            $request->enum('emotion', Emotion::class),
            $request->enum('moment', Moment::class),
            $request->validated('zone_code'),
        );

        return (new CheckInResource($checkIn))->response()->setStatusCode(201);
    }
}
