<?php

namespace App\Repositories\Eloquent;

use App\Models\Rol;
use App\Repositories\Contracts\RolRepositoryInterface;

class EloquentRolRepository implements RolRepositoryInterface
{
    public function buscarPorNombre(string $nombre): Rol
    {
        return Rol::query()->where('nombre', $nombre)->firstOrFail();
    }
}
