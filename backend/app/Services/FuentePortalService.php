<?php

namespace App\Services;

use App\Models\FuentePortal;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class FuentePortalService
{
    public function __construct(
        private readonly FuentePortalRepositoryInterface $fuenteRepository,
    ) {}

    /** @return Collection<int, FuentePortal> */
    public function listarTodas(): Collection
    {
        return $this->fuenteRepository->listarTodas();
    }

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): FuentePortal
    {
        return $this->fuenteRepository->crear($datos);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(FuentePortal $fuente, array $datos): FuentePortal
    {
        return $this->fuenteRepository->actualizar($fuente, $datos);
    }

    public function eliminar(FuentePortal $fuente): void
    {
        $this->fuenteRepository->eliminar($fuente);
    }
}
