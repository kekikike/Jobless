<?php

namespace App\Repositories\Contracts;

use App\Models\Habilidad;
use Illuminate\Database\Eloquent\Collection;

interface HabilidadRepositoryInterface
{
    /**
     * @return Collection<int, Habilidad>
     */
    public function buscarCatalogo(?string $buscar = null): Collection;
}
