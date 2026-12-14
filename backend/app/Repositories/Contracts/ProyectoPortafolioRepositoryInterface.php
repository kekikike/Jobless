<?php

namespace App\Repositories\Contracts;

use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Collection;

interface ProyectoPortafolioRepositoryInterface
{
    /** @return Collection<int, Proyecto> */
    public function listarPorUsuario(int $idUsuario): Collection;

    public function buscarPorId(int $idProyecto): ?Proyecto;

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, int>  $habilidadIds
     */
    public function crear(array $datos, array $habilidadIds = []): Proyecto;

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, int>|null  $habilidadIds
     */
    public function actualizar(Proyecto $proyecto, array $datos, ?array $habilidadIds = null): Proyecto;

    public function eliminar(Proyecto $proyecto): void;
}
