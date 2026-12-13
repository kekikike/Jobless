<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\SincronizarHabilidadesRequest;
use App\Http\Resources\HabilidadResource;
use App\Http\Resources\PerfilResource;
use App\Services\HabilidadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HabilidadController extends Controller
{
    public function __construct(
        private readonly HabilidadService $habilidadService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $habilidades = $this->habilidadService->buscarCatalogo($request->query('buscar'));

        return HabilidadResource::collection($habilidades);
    }

    public function sincronizar(SincronizarHabilidadesRequest $request): PerfilResource
    {
        $perfil = $this->habilidadService->sincronizarPerfil(
            $request->user(),
            $request->validated('habilidades')
        );

        return new PerfilResource($perfil);
    }
}
