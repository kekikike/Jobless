<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\SincronizarIdiomasRequest;
use App\Http\Resources\IdiomaResource;
use App\Http\Resources\PerfilResource;
use App\Services\IdiomaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class IdiomaController extends Controller
{
    public function __construct(
        private readonly IdiomaService $idiomaService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $idiomas = $this->idiomaService->buscarCatalogo($request->query('buscar'));

        return IdiomaResource::collection($idiomas);
    }

    public function sincronizar(SincronizarIdiomasRequest $request): PerfilResource
    {
        $perfil = $this->idiomaService->sincronizarPerfil(
            $request->user(),
            $request->validated('idiomas')
        );

        return new PerfilResource($perfil);
    }
}
