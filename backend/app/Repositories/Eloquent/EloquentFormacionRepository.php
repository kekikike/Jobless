<?php

namespace App\Repositories\Eloquent;

use App\Models\Formacion;
use App\Repositories\Contracts\FormacionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentFormacionRepository implements FormacionRepositoryInterface
{
    public function listarPorPerfil(int $idPerfil): Collection
    {
        return Formacion::query()
            ->where('id_perfil', $idPerfil)
            ->orderByDesc('fecha_inicio')
            ->get();
    }

    public function crearParaPerfil(int $idPerfil, array $datos): Formacion
    {
        return Formacion::query()->create(array_merge($datos, [
            'id_perfil' => $idPerfil,
        ]));
    }

    public function actualizar(Formacion $formacion, array $datos): Formacion
    {
        $formacion->update($datos);

        return $formacion->fresh();
    }

    public function eliminar(Formacion $formacion): void
    {
        $formacion->delete();
    }
}
