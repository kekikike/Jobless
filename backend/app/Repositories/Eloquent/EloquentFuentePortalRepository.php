<?php

namespace App\Repositories\Eloquent;

use App\Models\FuentePortal;
use App\Models\Usuario;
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

    public function listarParaUsuario(Usuario $usuario): Collection
    {
        $query = FuentePortal::withCount('ofertas');

        if (! $usuario->esAdmin()) {
            $query->where(function ($q) use ($usuario): void {
                $q->whereNull('id_usuario')
                    ->orWhere('id_usuario', $usuario->id_usuario);
            });
        }

        return $query
            ->orderByRaw('id_usuario IS NOT NULL')
            ->orderByDesc('activa')
            ->orderBy('nombre')
            ->get();
    }

    public function listarActivas(?Usuario $usuario = null): Collection
    {
        $query = FuentePortal::where('activa', true);

        if ($usuario !== null && ! $usuario->esAdmin()) {
            $query->where(function ($q) use ($usuario): void {
                $q->whereNull('id_usuario')
                    ->orWhere('id_usuario', $usuario->id_usuario);
            });
        }

        return $query->get();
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

        return $fuente->refresh()->loadCount('ofertas');
    }

    public function eliminar(FuentePortal $fuente): void
    {
        $fuente->delete();
    }
}
