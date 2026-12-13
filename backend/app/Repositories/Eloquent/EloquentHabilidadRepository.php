<?php

namespace App\Repositories\Eloquent;

use App\Models\Habilidad;
use App\Repositories\Contracts\HabilidadRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentHabilidadRepository implements HabilidadRepositoryInterface
{
    public function buscarCatalogo(?string $buscar = null): Collection
    {
        return Habilidad::query()
            ->when(
                filled($buscar),
                fn ($query) => $query->where('nombre', 'like', '%'.trim((string) $buscar).'%')
            )
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get();
    }
}
