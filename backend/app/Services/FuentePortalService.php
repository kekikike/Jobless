<?php

namespace App\Services;

use App\Models\FuentePortal;
use App\Models\Usuario;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use App\Services\Ingesta\RegistroConectores;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

class FuentePortalService
{
    public function __construct(
        private readonly FuentePortalRepositoryInterface $fuenteRepository,
        private readonly RegistroConectores $registroConectores,
    ) {}

    /** @return Collection<int, FuentePortal> */
    public function listarParaUsuario(Usuario $usuario): Collection
    {
        return $this->fuenteRepository->listarParaUsuario($usuario);
    }

    /** @param array<string, mixed> $datos */
    public function crear(Usuario $usuario, array $datos): FuentePortal
    {
        $datos['id_usuario'] = $usuario->esAdmin() ? null : $usuario->id_usuario;
        $datos['conector'] = $this->registroConectores->inferirClave(
            isset($datos['conector']) && is_string($datos['conector']) ? $datos['conector'] : null,
            isset($datos['url_base']) && is_string($datos['url_base']) ? $datos['url_base'] : null
        );

        return $this->fuenteRepository->crear($datos);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Usuario $usuario, FuentePortal $fuente, array $datos): FuentePortal
    {
        Gate::forUser($usuario)->authorize('update', $fuente);

        if (array_key_exists('url_base', $datos) || array_key_exists('conector', $datos)) {
            $url = isset($datos['url_base']) && is_string($datos['url_base'])
                ? $datos['url_base']
                : $fuente->url_base;
            $conectorExplicito = array_key_exists('conector', $datos)
                ? (is_string($datos['conector']) ? $datos['conector'] : null)
                : null;

            $datos['conector'] = $this->registroConectores->inferirClave(
                $conectorExplicito,
                $url
            );
        }

        return $this->fuenteRepository->actualizar($fuente, $datos);
    }

    public function eliminar(Usuario $usuario, FuentePortal $fuente): void
    {
        Gate::forUser($usuario)->authorize('delete', $fuente);

        $this->fuenteRepository->eliminar($fuente);
    }
}
