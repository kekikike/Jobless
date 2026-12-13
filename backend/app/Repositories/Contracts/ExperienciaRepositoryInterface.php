<?php

namespace App\Repositories\Contracts;

use App\Models\Experiencia;
use Illuminate\Database\Eloquent\Collection;

interface ExperienciaRepositoryInterface
{
    /**
     * @return Collection<int, Experiencia>
     */
    public function listarPorPerfil(int $idPerfil): Collection;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crearParaPerfil(int $idPerfil, array $datos): Experiencia;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Experiencia $experiencia, array $datos): Experiencia;

    public function eliminar(Experiencia $experiencia): void;
}
