<?php

namespace App\Repositories\Eloquent;

use App\Models\Proyecto;
use App\Repositories\Contracts\ProyectoPortafolioRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentProyectoPortafolioRepository implements ProyectoPortafolioRepositoryInterface
{
    public function listarPorUsuario(int $idUsuario): Collection
    {
        return Proyecto::with('habilidades')
            ->where('id_usuario', $idUsuario)
            ->orderByDesc('created_at')
            ->get();
    }

    public function buscarPorId(int $idProyecto): ?Proyecto
    {
        return Proyecto::with('habilidades')->find($idProyecto);
    }

    public function crear(array $datos, array $habilidadIds = []): Proyecto
    {
        $proyecto = Proyecto::create($datos);

        if ($habilidadIds !== []) {
            $proyecto->habilidades()->sync($habilidadIds);
        }

        return $proyecto->refresh()->load('habilidades');
    }

    public function actualizar(Proyecto $proyecto, array $datos, ?array $habilidadIds = null): Proyecto
    {
        $proyecto->update($datos);

        if ($habilidadIds !== null) {
            $proyecto->habilidades()->sync($habilidadIds);
        }

        return $proyecto->refresh()->load('habilidades');
    }

    public function eliminar(Proyecto $proyecto): void
    {
        $proyecto->delete();
    }
}
