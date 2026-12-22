<?php

namespace App\Repositories\Contracts;

use App\Models\Idioma;
use Illuminate\Database\Eloquent\Collection;

interface IdiomaRepositoryInterface
{
    /**
     * @return Collection<int, Idioma>
     */
    public function buscarCatalogo(?string $buscar = null): Collection;
}
