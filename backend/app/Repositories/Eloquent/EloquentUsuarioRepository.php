<?php

namespace App\Repositories\Eloquent;

use App\Models\Usuario;
use App\Repositories\Contracts\UsuarioRepositoryInterface;

class EloquentUsuarioRepository implements UsuarioRepositoryInterface
{
    public function crear(array $datos): Usuario
    {
        return Usuario::query()->create($datos);
    }

    public function buscarPorNombreUsuario(string $nombreUsuario): ?Usuario
    {
        return Usuario::query()
            ->with('rol')
            ->where('nombre_usuario', $nombreUsuario)
            ->first();
    }

    public function cargarRelaciones(Usuario $usuario): Usuario
    {
        return $usuario->load([
            'rol',
            'perfil.enlaces',
            'perfil.formaciones',
            'perfil.experiencias',
            'perfil.habilidades',
        ]);
    }
}
