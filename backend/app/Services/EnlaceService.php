<?php

namespace App\Services;

use App\Models\EnlaceProfesional;
use App\Models\Usuario;
use App\Repositories\Contracts\EnlaceRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class EnlaceService
{
    public function __construct(
        private readonly EnlaceRepositoryInterface $enlaceRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
    ) {}

    /**
     * @return Collection<int, EnlaceProfesional>
     */
    public function listar(Usuario $usuario): Collection
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('view', $perfil);

        return $this->enlaceRepository->listarPorPerfil($perfil->id_perfil);
    }

    public function obtener(Usuario $usuario, EnlaceProfesional $enlace): EnlaceProfesional
    {
        Gate::forUser($usuario)->authorize('view', $enlace);

        return $enlace;
    }

    /**
     * @param  array{tipo: string, url: string}  $datos
     */
    public function crear(Usuario $usuario, array $datos): EnlaceProfesional
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('update', $perfil);

        return $this->enlaceRepository->crearParaPerfil($perfil->id_perfil, $datos);
    }

    /**
     * @param  array{tipo: string, url: string}  $datos
     */
    public function actualizar(Usuario $usuario, EnlaceProfesional $enlace, array $datos): EnlaceProfesional
    {
        Gate::forUser($usuario)->authorize('update', $enlace);

        return $this->enlaceRepository->actualizar($enlace, $datos);
    }

    public function eliminar(Usuario $usuario, EnlaceProfesional $enlace): void
    {
        Gate::forUser($usuario)->authorize('delete', $enlace);

        $this->enlaceRepository->eliminar($enlace);
    }
}
