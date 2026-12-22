<?php

namespace App\Services;

use App\Models\Idioma;
use App\Models\Perfil;
use App\Models\Usuario;
use App\Repositories\Contracts\IdiomaRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class IdiomaService
{
    public function __construct(
        private readonly IdiomaRepositoryInterface $idiomaRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
    ) {}

    /**
     * @return Collection<int, Idioma>
     */
    public function buscarCatalogo(?string $buscar = null): Collection
    {
        return $this->idiomaRepository->buscarCatalogo($buscar);
    }

    /**
     * @param  array<int, array{id_idioma: int, nivel: string}>  $idiomas
     */
    public function sincronizarPerfil(Usuario $usuario, array $idiomas): Perfil
    {
        return DB::transaction(function () use ($usuario, $idiomas): Perfil {
            $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
            Gate::forUser($usuario)->authorize('update', $perfil);

            $datosPivot = [];
            foreach ($idiomas as $item) {
                $datosPivot[(int) $item['id_idioma']] = [
                    'nivel' => $item['nivel'],
                ];
            }

            return $this->perfilRepository->sincronizarIdiomas($perfil, $datosPivot);
        });
    }
}
