<?php

namespace App\Repositories\Contracts;

use App\Models\Postulacion;
use Illuminate\Database\Eloquent\Collection;

interface PostulacionRepositoryInterface
{
    /** @return Collection<int, Postulacion> */
    public function listarPorUsuario(int $idUsuario): Collection;

    public function buscarPorId(int $idPostulacion): ?Postulacion;

    public function buscarPorUsuarioYOferta(int $idUsuario, int $idOferta): ?Postulacion;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): Postulacion;

    /** @param array<string, mixed> $datos */
    public function actualizar(Postulacion $postulacion, array $datos): Postulacion;

    public function eliminar(Postulacion $postulacion): void;

    /** @return array<string, int> */
    public function contarPorEstadoUsuario(int $idUsuario): array;
}
