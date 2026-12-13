<?php

namespace App\Services;

use App\Models\Perfil;
use App\Models\Usuario;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use Illuminate\Support\Facades\Gate;

class PerfilService
{
    public function __construct(
        private readonly PerfilRepositoryInterface $perfilRepository,
    ) {}

    public function obtener(Usuario $usuario): Perfil
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('view', $perfil);

        return $perfil;
    }

    /**
     * @param  array{titular?: ?string, resumen?: ?string, ubicacion?: ?string}  $datos
     */
    public function actualizar(Usuario $usuario, array $datos): Perfil
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        Gate::forUser($usuario)->authorize('update', $perfil);

        return $this->perfilRepository->actualizar($perfil, [
            'titular' => array_key_exists('titular', $datos) ? $datos['titular'] : $perfil->titular,
            'resumen' => array_key_exists('resumen', $datos) ? $datos['resumen'] : $perfil->resumen,
            'ubicacion' => array_key_exists('ubicacion', $datos) ? $datos['ubicacion'] : $perfil->ubicacion,
        ]);
    }
}
