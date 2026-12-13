<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\ActualizarPerfilRequest;
use App\Http\Resources\PerfilResource;
use App\Services\PerfilService;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function __construct(
        private readonly PerfilService $perfilService,
    ) {}

    public function show(Request $request): PerfilResource
    {
        $perfil = $this->perfilService->obtener($request->user());

        return new PerfilResource($perfil);
    }

    public function update(ActualizarPerfilRequest $request): PerfilResource
    {
        $perfil = $this->perfilService->actualizar($request->user(), $request->validated());

        return new PerfilResource($perfil);
    }
}
