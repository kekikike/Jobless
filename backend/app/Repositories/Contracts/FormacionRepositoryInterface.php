<?php

namespace App\Repositories\Contracts;

use App\Models\Formacion;
use Illuminate\Database\Eloquent\Collection;

interface FormacionRepositoryInterface
{
    /**
     * @return Collection<int, Formacion>
     */
    public function listarPorPerfil(int $idPerfil): Collection;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crearParaPerfil(int $idPerfil, array $datos): Formacion;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Formacion $formacion, array $datos): Formacion;

    public function eliminar(Formacion $formacion): void;
}
