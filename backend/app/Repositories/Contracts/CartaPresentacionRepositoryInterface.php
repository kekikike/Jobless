<?php

namespace App\Repositories\Contracts;

use App\Models\CartaPresentacion;
use Illuminate\Database\Eloquent\Collection;

interface CartaPresentacionRepositoryInterface
{
    /** @return Collection<int, CartaPresentacion> */
    public function listarPorUsuario(int $idUsuario): Collection;

    public function buscarPorId(int $idCarta): ?CartaPresentacion;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): CartaPresentacion;

    /** @param array<string, mixed> $datos */
    public function actualizar(CartaPresentacion $carta, array $datos): CartaPresentacion;

    public function eliminar(CartaPresentacion $carta): void;
}
