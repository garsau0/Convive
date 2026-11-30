<?php

namespace App\Http\Controllers\HelpRequest;

use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\HelpRequest\CreateHelpRequestRequest;
use App\Http\Resources\HelpRequest\HelpRequestResource;
use App\Models\HelpRequest\HelpRequest;
use App\Models\HelpRequest\UseCases\HelpRequestUseCases;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HelpRequestController extends Controller
{
    public function __construct(private HelpRequestUseCases $helpRequests) {}

    public function store(CreateHelpRequestRequest $request): JsonResponse
    {
        $result = $this->helpRequests->request(
            $request->user(),
            $request->enum('level', HelpLevel::class),
            $request->validated('zone_code'),
            $request->validated('target_adult_id'),
            $request->enum('source', HelpSource::class) ?? HelpSource::App,
        );

        return (new HelpRequestResource($result['help_request']))
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }

    public function active(Request $request): JsonResponse
    {
        $active = $this->helpRequests->active($request->user());

        return response()->json(['data' => $active ? (new HelpRequestResource($active))->resolve($request) : null]);
    }

    public function show(Request $request, int $id): HelpRequestResource
    {
        return new HelpRequestResource($this->ownRequestOrFail($request, $id));
    }

    public function cancel(Request $request, int $id): HelpRequestResource
    {
        $helpRequest = $this->ownRequestOrFail($request, $id);
        abort_unless($helpRequest->status->isOpen(), 409, 'La petición ya estaba cerrada.');

        return new HelpRequestResource($this->helpRequests->cancel($helpRequest));
    }

    // 404 también si la petición es de otro alumno: así no se puede saber qué ids existen
    private function ownRequestOrFail(Request $request, int $id): HelpRequest
    {
        $helpRequest = $this->helpRequests->findForStudent($request->user(), $id);
        $this->abortIfMissing($helpRequest);

        return $helpRequest;
    }
}
