<?php

namespace App\Repositories\Contracts;

use App\Models\Rol;

interface RolRepositoryInterface
{
    public function buscarPorNombre(string $nombre): Rol;
}
