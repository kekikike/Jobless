<?php

namespace App\Repositories\Eloquent;

use App\Models\Idioma;
use App\Repositories\Contracts\IdiomaRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentIdiomaRepository implements IdiomaRepositoryInterface
{
    public function buscarCatalogo(?string $buscar = null): Collection
    {
        return Idioma::query()
            ->when(
                filled($buscar),
                fn ($query) => $query->where('nombre', 'like', '%'.trim((string) $buscar).'%')
            )
            ->orderBy('nombre')
            ->get();
    }
}
