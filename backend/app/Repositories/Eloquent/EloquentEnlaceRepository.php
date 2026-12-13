<?php

namespace App\Repositories\Eloquent;

use App\Models\EnlaceProfesional;
use App\Repositories\Contracts\EnlaceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentEnlaceRepository implements EnlaceRepositoryInterface
{
    public function listarPorPerfil(int $idPerfil): Collection
    {
        return EnlaceProfesional::query()
            ->where('id_perfil', $idPerfil)
            ->orderBy('id_enlace')
            ->get();
    }

    public function crearParaPerfil(int $idPerfil, array $datos): EnlaceProfesional
    {
        return EnlaceProfesional::query()->create(array_merge($datos, [
            'id_perfil' => $idPerfil,
        ]));
    }

    public function actualizar(EnlaceProfesional $enlace, array $datos): EnlaceProfesional
    {
        $enlace->update($datos);

        return $enlace->fresh();
    }

    public function eliminar(EnlaceProfesional $enlace): void
    {
        $enlace->delete();
    }
}
