<?php

namespace App\Repositories\Contracts;

use App\Models\FuentePortal;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;

interface FuentePortalRepositoryInterface
{
    /** @return Collection<int, FuentePortal> */
    public function listarTodas(): Collection;

    /** @return Collection<int, FuentePortal> */
    public function listarParaUsuario(Usuario $usuario): Collection;

    /** @return Collection<int, FuentePortal> */
    public function listarActivas(?Usuario $usuario = null): Collection;

    public function buscarPorId(int $idFuente): ?FuentePortal;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): FuentePortal;

    /** @param array<string, mixed> $datos */
    public function actualizar(FuentePortal $fuente, array $datos): FuentePortal;

    public function eliminar(FuentePortal $fuente): void;
}
