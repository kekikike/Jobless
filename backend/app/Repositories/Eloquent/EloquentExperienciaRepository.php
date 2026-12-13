<?php

namespace App\Repositories\Eloquent;

use App\Models\Experiencia;
use App\Repositories\Contracts\ExperienciaRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentExperienciaRepository implements ExperienciaRepositoryInterface
{
    public function listarPorPerfil(int $idPerfil): Collection
    {
        return Experiencia::query()
            ->where('id_perfil', $idPerfil)
            ->orderByDesc('fecha_inicio')
            ->get();
    }

    public function crearParaPerfil(int $idPerfil, array $datos): Experiencia
    {
        return Experiencia::query()->create(array_merge($datos, [
            'id_perfil' => $idPerfil,
        ]));
    }

    public function actualizar(Experiencia $experiencia, array $datos): Experiencia
    {
        $experiencia->update($datos);

        return $experiencia->fresh();
    }

    public function eliminar(Experiencia $experiencia): void
    {
        $experiencia->delete();
    }
}
