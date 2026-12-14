<?php

namespace App\Repositories\Eloquent;

use App\Models\FuentePortal;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentFuentePortalRepository implements FuentePortalRepositoryInterface
{
    public function listarTodas(): Collection
    {
        return FuentePortal::withCount('ofertas')
            ->orderByDesc('activa')
            ->orderBy('nombre')
            ->get();
    }

    public function listarActivas(): Collection
    {
        return FuentePortal::where('activa', true)->get();
    }

    public function buscarPorId(int $idFuente): ?FuentePortal
    {
        return FuentePortal::withCount('ofertas')->find($idFuente);
    }

    public function crear(array $datos): FuentePortal
    {
        return FuentePortal::create($datos);
    }

    public function actualizar(FuentePortal $fuente, array $datos): FuentePortal
    {
        $fuente->update($datos);

        return $fuente->refresh();
    }

    public function eliminar(FuentePortal $fuente): void
    {
        $fuente->delete();
    }
}
