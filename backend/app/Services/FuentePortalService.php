<?php

namespace App\Services;

use App\Models\FuentePortal;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use App\Services\Ingesta\RegistroConectores;
use Illuminate\Database\Eloquent\Collection;

class FuentePortalService
{
    public function __construct(
        private readonly FuentePortalRepositoryInterface $fuenteRepository,
        private readonly RegistroConectores $registroConectores,
    ) {}

    /** @return Collection<int, FuentePortal> */
    public function listarTodas(): Collection
    {
        return $this->fuenteRepository->listarTodas();
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): FuentePortal
    {
        $datos['conector'] = $this->registroConectores->inferirClave(
            isset($datos['conector']) && is_string($datos['conector']) ? $datos['conector'] : null,
            isset($datos['url_base']) && is_string($datos['url_base']) ? $datos['url_base'] : null
        );

        return $this->fuenteRepository->crear($datos);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(FuentePortal $fuente, array $datos): FuentePortal
    {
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

    public function eliminar(FuentePortal $fuente): void
    {
        $this->fuenteRepository->eliminar($fuente);
    }
}
