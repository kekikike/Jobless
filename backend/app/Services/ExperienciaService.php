<?php

namespace App\Services;

use App\Models\Experiencia;
use App\Models\Usuario;
use App\Repositories\Contracts\ExperienciaRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class ExperienciaService
{
    public function __construct(
        private readonly ExperienciaRepositoryInterface $experienciaRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
    ) {}

    /**
     * @return Collection<int, Experiencia>
     */
    public function listar(Usuario $usuario): Collection
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('view', $perfil);

        return $this->experienciaRepository->listarPorPerfil($perfil->id_perfil);
    }

    public function obtener(Usuario $usuario, Experiencia $experiencia): Experiencia
    {
        Gate::forUser($usuario)->authorize('view', $experiencia);

        return $experiencia;
    }

    /**
     * @param  array{empresa: string, cargo: string, descripcion?: ?string, fecha_inicio: string, fecha_fin?: ?string}  $datos
     */
    public function crear(Usuario $usuario, array $datos): Experiencia
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('update', $perfil);

        return $this->experienciaRepository->crearParaPerfil($perfil->id_perfil, $datos);
    }

    /**
     * @param  array{empresa: string, cargo: string, descripcion?: ?string, fecha_inicio: string, fecha_fin?: ?string}  $datos
     */
    public function actualizar(Usuario $usuario, Experiencia $experiencia, array $datos): Experiencia
    {
        Gate::forUser($usuario)->authorize('update', $experiencia);

        return $this->experienciaRepository->actualizar($experiencia, $datos);
    }

    public function eliminar(Usuario $usuario, Experiencia $experiencia): void
    {
        Gate::forUser($usuario)->authorize('delete', $experiencia);

        $this->experienciaRepository->eliminar($experiencia);
    }
}
