<?php

namespace App\Repositories\Contracts;

use App\Models\Perfil;

interface PerfilRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crearParaUsuario(int $idUsuario, array $datos = []): Perfil;

    public function obtenerPorUsuarioConDetalles(int $idUsuario): Perfil;

    public function buscarPorUsuarioId(int $idUsuario): ?Perfil;

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Perfil $perfil, array $datos): Perfil;

    /**
     * @param  array<int, array{nivel: string, anios_experiencia: float|int|string}>  $habilidadesPivot
     */
    public function sincronizarHabilidades(Perfil $perfil, array $habilidadesPivot): Perfil;

    /**
     * @param  array<int, array{nivel: string}>  $idiomasPivot
     */
    public function sincronizarIdiomas(Perfil $perfil, array $idiomasPivot): Perfil;
}
