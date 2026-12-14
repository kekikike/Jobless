<?php

namespace App\Repositories\Eloquent;

use App\Models\CartaPresentacion;
use App\Repositories\Contracts\CartaPresentacionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentCartaPresentacionRepository implements CartaPresentacionRepositoryInterface
{
    public function listarPorUsuario(int $idUsuario): Collection
    {
        return CartaPresentacion::with('oferta.empresa')
            ->where('id_usuario', $idUsuario)
            ->orderByDesc('fecha_generacion')
            ->get();
    }

    public function buscarPorId(int $idCarta): ?CartaPresentacion
    {
        return CartaPresentacion::with('oferta.empresa')->find($idCarta);
    }

    public function crear(array $datos): CartaPresentacion
    {
        return CartaPresentacion::create(array_merge([
            'fecha_generacion' => now(),
            'fecha_edicion' => now(),
        ], $datos))->load('oferta.empresa');
    }

    public function actualizar(CartaPresentacion $carta, array $datos): CartaPresentacion
    {
        $carta->update(array_merge($datos, ['fecha_edicion' => now()]));

        return $carta->refresh()->load('oferta.empresa');
    }

    public function eliminar(CartaPresentacion $carta): void
    {
        $carta->delete();
    }
}
