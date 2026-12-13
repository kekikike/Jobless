<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\GuardarFormacionRequest;
use App\Http\Resources\FormacionResource;
use App\Http\Resources\MensajeResource;
use App\Models\Formacion;
use App\Services\FormacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FormacionController extends Controller
{
    public function __construct(
        private readonly FormacionService $formacionService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $formaciones = $this->formacionService->listar($request->user());

        return FormacionResource::collection($formaciones);
    }

    public function store(GuardarFormacionRequest $request): JsonResponse
    {
        $formacion = $this->formacionService->crear($request->user(), $request->validated());

        return (new FormacionResource($formacion))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Formacion $formacion): FormacionResource
    {
        $recurso = $this->formacionService->obtener($request->user(), $formacion);

        return new FormacionResource($recurso);
    }

    public function update(GuardarFormacionRequest $request, Formacion $formacion): FormacionResource
    {
        $actualizada = $this->formacionService->actualizar($request->user(), $formacion, $request->validated());

        return new FormacionResource($actualizada);
    }

    public function destroy(Request $request, Formacion $formacion): MensajeResource
    {
        $this->formacionService->eliminar($request->user(), $formacion);

        return new MensajeResource(['mensaje' => 'Formación académica eliminada correctamente.']);
    }
}
