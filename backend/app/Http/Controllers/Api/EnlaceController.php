<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\GuardarEnlaceRequest;
use App\Http\Resources\EnlaceProfesionalResource;
use App\Http\Resources\MensajeResource;
use App\Models\EnlaceProfesional;
use App\Services\EnlaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EnlaceController extends Controller
{
    public function __construct(
        private readonly EnlaceService $enlaceService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $enlaces = $this->enlaceService->listar($request->user());

        return EnlaceProfesionalResource::collection($enlaces);
    }

    public function store(GuardarEnlaceRequest $request): JsonResponse
    {
        $enlace = $this->enlaceService->crear($request->user(), $request->validated());

        return (new EnlaceProfesionalResource($enlace))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, EnlaceProfesional $enlace): EnlaceProfesionalResource
    {
        $recurso = $this->enlaceService->obtener($request->user(), $enlace);

        return new EnlaceProfesionalResource($recurso);
    }

    public function update(GuardarEnlaceRequest $request, EnlaceProfesional $enlace): EnlaceProfesionalResource
    {
        $actualizado = $this->enlaceService->actualizar($request->user(), $enlace, $request->validated());

        return new EnlaceProfesionalResource($actualizado);
    }

    public function destroy(Request $request, EnlaceProfesional $enlace): MensajeResource
    {
        $this->enlaceService->eliminar($request->user(), $enlace);

        return new MensajeResource(['mensaje' => 'Enlace profesional eliminado correctamente.']);
    }
}
