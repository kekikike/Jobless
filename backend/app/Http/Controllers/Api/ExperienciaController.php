<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\GuardarExperienciaRequest;
use App\Http\Resources\ExperienciaResource;
use App\Http\Resources\MensajeResource;
use App\Models\Experiencia;
use App\Services\ExperienciaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExperienciaController extends Controller
{
    public function __construct(
        private readonly ExperienciaService $experienciaService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $experiencias = $this->experienciaService->listar($request->user());

        return ExperienciaResource::collection($experiencias);
    }

    public function store(GuardarExperienciaRequest $request): JsonResponse
    {
        $experiencia = $this->experienciaService->crear($request->user(), $request->validated());

        return (new ExperienciaResource($experiencia))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Experiencia $experiencia): ExperienciaResource
    {
        $recurso = $this->experienciaService->obtener($request->user(), $experiencia);

        return new ExperienciaResource($recurso);
    }

    public function update(GuardarExperienciaRequest $request, Experiencia $experiencia): ExperienciaResource
    {
        $actualizada = $this->experienciaService->actualizar($request->user(), $experiencia, $request->validated());

        return new ExperienciaResource($actualizada);
    }

    public function destroy(Request $request, Experiencia $experiencia): MensajeResource
    {
        $this->experienciaService->eliminar($request->user(), $experiencia);

        return new MensajeResource(['mensaje' => 'Experiencia laboral eliminada correctamente.']);
    }
}
