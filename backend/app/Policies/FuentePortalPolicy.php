<?php

namespace App\Policies;

use App\Models\FuentePortal;
use App\Models\Usuario;

class FuentePortalPolicy
{
    public function view(Usuario $usuario, FuentePortal $fuente): bool
    {
        if ($fuente->esBase() || $usuario->esAdmin()) {
            return true;
        }

        return (int) $fuente->id_usuario === (int) $usuario->id_usuario;
    }

    public function update(Usuario $usuario, FuentePortal $fuente): bool
    {
        if ($usuario->esAdmin()) {
            return true;
        }

        return ! $fuente->esBase() && (int) $fuente->id_usuario === (int) $usuario->id_usuario;
    }

    public function delete(Usuario $usuario, FuentePortal $fuente): bool
    {
        if ($usuario->esAdmin()) {
            return true;
        }

        return ! $fuente->esBase() && (int) $fuente->id_usuario === (int) $usuario->id_usuario;
    }
}
