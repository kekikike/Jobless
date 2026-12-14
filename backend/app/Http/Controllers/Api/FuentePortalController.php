<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FuentePortalRequest;
use App\Http\Resources\FuentePortalResource;
use App\Models\FuentePortal;
use App\Services\FuentePortalService;
use Illuminate\Http\JsonResponse;

class FuentePortalController extends Controller
{
    public function __construct(
        private readonly FuentePortalService $fuenteService,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => FuentePortalResource::collection($this->fuenteService->listarTodas()),
        ]);
    }

    public function store(FuentePortalRequest $request): JsonResponse
    {
        $fuente = $this->fuenteService->crear($request->validated());

        return response()->json([
            'message' => 'Fuente registrada correctamente.',
            'data' => new FuentePortalResource($fuente),
        ], 201);
    }

    public function update(FuentePortalRequest $request, FuentePortal $fuente): JsonResponse
    {
        $actualizada = $this->fuenteService->actualizar($fuente, $request->validated());

        return response()->json([
            'message' => 'Fuente actualizada correctamente.',
            'data' => new FuentePortalResource($actualizada),
        ]);
    }

    public function destroy(FuentePortal $fuente): JsonResponse
    {
        $this->fuenteService->eliminar($fuente);

        return response()->json([
            'message' => 'Fuente eliminada correctamente.',
        ]);
    }
}
