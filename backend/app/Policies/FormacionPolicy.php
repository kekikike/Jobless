<?php

namespace App\Policies;

use App\Models\Formacion;
use App\Models\Usuario;

class FormacionPolicy
{
    public function view(Usuario $usuario, Formacion $formacion): bool
    {
        return (int) $formacion->perfil->id_usuario === (int) $usuario->id_usuario;
    }

    public function update(Usuario $usuario, Formacion $formacion): bool
    {
        return (int) $formacion->perfil->id_usuario === (int) $usuario->id_usuario;
    }

    public function delete(Usuario $usuario, Formacion $formacion): bool
    {
        return (int) $formacion->perfil->id_usuario === (int) $usuario->id_usuario;
    }
}
