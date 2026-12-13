<?php

namespace App\Services;

use App\Models\Habilidad;
use App\Models\Perfil;
use App\Models\Usuario;
use App\Repositories\Contracts\HabilidadRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class HabilidadService
{
    public function __construct(
        private readonly HabilidadRepositoryInterface $habilidadRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
    ) {}

    /**
     * @return Collection<int, Habilidad>
     */
    public function buscarCatalogo(?string $buscar = null): Collection
    {
        return $this->habilidadRepository->buscarCatalogo($buscar);
    }

    /**
     * @param  array<int, array{id_habilidad: int, nivel: string, anios_experiencia: float|int|string}>  $habilidades
     */
    public function sincronizarPerfil(Usuario $usuario, array $habilidades): Perfil
    {
        return DB::transaction(function () use ($usuario, $habilidades): Perfil {
            $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
            Gate::forUser($usuario)->authorize('update', $perfil);

            $datosPivot = [];
            foreach ($habilidades as $item) {
                $datosPivot[(int) $item['id_habilidad']] = [
                    'nivel' => $item['nivel'],
                    'anios_experiencia' => round((float) $item['anios_experiencia'], 1),
                ];
            }

            return $this->perfilRepository->sincronizarHabilidades($perfil, $datosPivot);
        });
    }
}
