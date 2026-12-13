<?php

namespace App\Repositories\Contracts;

use App\Models\EnlaceProfesional;
use Illuminate\Database\Eloquent\Collection;

interface EnlaceRepositoryInterface
{
    /**
     * @return Collection<int, EnlaceProfesional>
     */
    public function listarPorPerfil(int $idPerfil): Collection;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crearParaPerfil(int $idPerfil, array $datos): EnlaceProfesional;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(EnlaceProfesional $enlace, array $datos): EnlaceProfesional;

    public function eliminar(EnlaceProfesional $enlace): void;
}
