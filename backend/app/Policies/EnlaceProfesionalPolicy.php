<?php

namespace App\Policies;

use App\Models\EnlaceProfesional;
use App\Models\Usuario;

class EnlaceProfesionalPolicy
{
    public function view(Usuario $usuario, EnlaceProfesional $enlace): bool
    {
        return (int) $enlace->perfil->id_usuario === (int) $usuario->id_usuario;
    }

    public function update(Usuario $usuario, EnlaceProfesional $enlace): bool
    {
        return (int) $enlace->perfil->id_usuario === (int) $usuario->id_usuario;
    }

    public function delete(Usuario $usuario, EnlaceProfesional $enlace): bool
    {
        return (int) $enlace->perfil->id_usuario === (int) $usuario->id_usuario;
    }
}
