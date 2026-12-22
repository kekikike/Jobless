<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FuentePortalRequest;
use App\Http\Resources\FuentePortalResource;
use App\Models\FuentePortal;
use App\Services\FuentePortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FuentePortalController extends Controller
{
    public function __construct(
        private readonly FuentePortalService $fuenteService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => FuentePortalResource::collection(
                $this->fuenteService->listarParaUsuario($request->user())
            ),
        ]);
    }

    public function store(FuentePortalRequest $request): JsonResponse
    {
        $fuente = $this->fuenteService->crear($request->user(), $request->validated());

        return response()->json([
            'message' => 'Fuente registrada correctamente.',
            'data' => new FuentePortalResource($fuente),
        ], 201);
    }

    public function update(FuentePortalRequest $request, FuentePortal $fuente): JsonResponse
    {
        $actualizada = $this->fuenteService->actualizar($request->user(), $fuente, $request->validated());

        return response()->json([
            'message' => 'Fuente actualizada correctamente.',
            'data' => new FuentePortalResource($actualizada),
        ]);
    }

    public function destroy(Request $request, FuentePortal $fuente): JsonResponse
    {
        $this->fuenteService->eliminar($request->user(), $fuente);

        return response()->json([
            'message' => 'Fuente eliminada correctamente.',
        ]);
    }
}
