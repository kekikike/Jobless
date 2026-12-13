<?php

namespace App\Services;

use App\Models\Formacion;
use App\Models\Usuario;
use App\Repositories\Contracts\FormacionRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class FormacionService
{
    public function __construct(
        private readonly FormacionRepositoryInterface $formacionRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
    ) {}

    /**
     * @return Collection<int, Formacion>
     */
    public function listar(Usuario $usuario): Collection
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('view', $perfil);

        return $this->formacionRepository->listarPorPerfil($perfil->id_perfil);
    }

    public function obtener(Usuario $usuario, Formacion $formacion): Formacion
    {
        Gate::forUser($usuario)->authorize('view', $formacion);

        return $formacion;
    }

    /**
     * @param  array{institucion: string, titulo: string, fecha_inicio: string, fecha_fin?: ?string}  $datos
     */
    public function crear(Usuario $usuario, array $datos): Formacion
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('update', $perfil);

        return $this->formacionRepository->crearParaPerfil($perfil->id_perfil, $datos);
    }

    /**
     * @param  array{institucion: string, titulo: string, fecha_inicio: string, fecha_fin?: ?string}  $datos
     */
    public function actualizar(Usuario $usuario, Formacion $formacion, array $datos): Formacion
    {
        Gate::forUser($usuario)->authorize('update', $formacion);

        return $this->formacionRepository->actualizar($formacion, $datos);
    }

    public function eliminar(Usuario $usuario, Formacion $formacion): void
    {
        Gate::forUser($usuario)->authorize('delete', $formacion);

        $this->formacionRepository->eliminar($formacion);
    }
}
