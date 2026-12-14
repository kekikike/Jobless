<?php

namespace App\Repositories\Contracts;

use App\Models\FuentePortal;
use Illuminate\Database\Eloquent\Collection;

interface FuentePortalRepositoryInterface
{
    /** @return Collection<int, FuentePortal> */
    public function listarTodas(): Collection;

    /** @return Collection<int, FuentePortal> */
    public function listarActivas(): Collection;

    public function buscarPorId(int $idFuente): ?FuentePortal;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): FuentePortal;

    /** @param array<string, mixed> $datos */
    public function actualizar(FuentePortal $fuente, array $datos): FuentePortal;

    public function eliminar(FuentePortal $fuente): void;
}
