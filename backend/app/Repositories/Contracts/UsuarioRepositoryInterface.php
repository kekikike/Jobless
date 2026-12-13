<?php

namespace App\Repositories\Contracts;

use App\Models\Usuario;

interface UsuarioRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Usuario;

    public function buscarPorNombreUsuario(string $nombreUsuario): ?Usuario;

    public function cargarRelaciones(Usuario $usuario): Usuario;
}
