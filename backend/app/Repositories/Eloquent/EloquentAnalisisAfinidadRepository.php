<?php

namespace App\Repositories\Eloquent;

use App\Models\CalculoAfinidad;
use App\Repositories\Contracts\AnalisisAfinidadRepositoryInterface;

class EloquentAnalisisAfinidadRepository implements AnalisisAfinidadRepositoryInterface
{
    public function buscarPorPerfilYOferta(int $idPerfil, int $idOferta): ?CalculoAfinidad
    {
        return CalculoAfinidad::with('brechas')
            ->where('id_perfil', $idPerfil)
            ->where('id_oferta', $idOferta)
            ->first();
    }

    public function guardarPorPerfilYOferta(
        int $idPerfil,
        int $idOferta,
        array $datos,
        array $brechasPivot = []
    ): CalculoAfinidad {
        $calculo = CalculoAfinidad::updateOrCreate(
            [
                'id_perfil' => $idPerfil,
                'id_oferta' => $idOferta,
            ],
            array_merge($datos, ['fecha_calculo' => now()])
        );

        $calculo->brechas()->sync($brechasPivot);

        return $calculo->refresh()->load('brechas');
    }
}
