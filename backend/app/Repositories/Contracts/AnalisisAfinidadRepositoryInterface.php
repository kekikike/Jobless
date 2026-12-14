<?php

namespace App\Repositories\Contracts;

use App\Models\CalculoAfinidad;

interface AnalisisAfinidadRepositoryInterface
{
    public function buscarPorPerfilYOferta(int $idPerfil, int $idOferta): ?CalculoAfinidad;

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<int, array{prioridad: int}>  $brechasPivot
     */
    public function guardarPorPerfilYOferta(
        int $idPerfil,
        int $idOferta,
        array $datos,
        array $brechasPivot = []
    ): CalculoAfinidad;
}
