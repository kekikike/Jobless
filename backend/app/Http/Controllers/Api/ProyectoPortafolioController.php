<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProyectoPortafolioRequest;
use App\Http\Resources\ProyectoPortafolioResource;
use App\Models\Proyecto;
use App\Services\ProyectoPortafolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProyectoPortafolioController extends Controller
{
    public function __construct(
        private readonly ProyectoPortafolioService $proyectoService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $proyectos = $this->proyectoService->listarPorUsuario($request->user());

        return response()->json([
            'data' => ProyectoPortafolioResource::collection($proyectos),
        ]);
    }

    public function store(ProyectoPortafolioRequest $request): JsonResponse
    {
        $proyecto = $this->proyectoService->crear($request->user(), $request->validated());

        return response()->json([
            'message' => 'Proyecto agregado al portafolio.',
            'data' => new ProyectoPortafolioResource($proyecto),
        ], 201);
    }

    public function update(ProyectoPortafolioRequest $request, Proyecto $proyecto): JsonResponse
    {
        abort_if((int) $proyecto->id_usuario !== (int) $request->user()->id_usuario, 403, 'No tienes permiso para editar este proyecto.');

        $actualizado = $this->proyectoService->actualizar($proyecto, $request->validated());

        return response()->json([
            'message' => 'Proyecto actualizado correctamente.',
            'data' => new ProyectoPortafolioResource($actualizado),
        ]);
    }

    public function destroy(Request $request, Proyecto $proyecto): JsonResponse
    {
        abort_if((int) $proyecto->id_usuario !== (int) $request->user()->id_usuario, 403, 'No tienes permiso para eliminar este proyecto.');

        $this->proyectoService->eliminar($proyecto);

        return response()->json([
            'message' => 'Proyecto eliminado del portafolio.',
        ]);
    }
}
