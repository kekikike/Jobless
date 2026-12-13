<?php

namespace App\Policies;

use App\Models\Experiencia;
use App\Models\Usuario;

class ExperienciaPolicy
{
    public function view(Usuario $usuario, Experiencia $experiencia): bool
    {
        return (int) $experiencia->perfil->id_usuario === (int) $usuario->id_usuario;
    }

    public function update(Usuario $usuario, Experiencia $experiencia): bool
    {
        return (int) $experiencia->perfil->id_usuario === (int) $usuario->id_usuario;
    }

    public function delete(Usuario $usuario, Experiencia $experiencia): bool
    {
        return (int) $experiencia->perfil->id_usuario === (int) $usuario->id_usuario;
    }
}
