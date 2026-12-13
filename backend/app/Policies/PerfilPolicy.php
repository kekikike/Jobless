<?php

namespace App\Policies;

use App\Models\Perfil;
use App\Models\Usuario;

class PerfilPolicy
{
    public function view(Usuario $usuario, Perfil $perfil): bool
    {
        return (int) $perfil->id_usuario === (int) $usuario->id_usuario;
    }

    public function update(Usuario $usuario, Perfil $perfil): bool
    {
        return (int) $perfil->id_usuario === (int) $usuario->id_usuario;
    }
}
