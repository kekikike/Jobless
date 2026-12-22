<?php

namespace App\Repositories\Eloquent;

use App\Models\Perfil;
use App\Repositories\Contracts\PerfilRepositoryInterface;

class EloquentPerfilRepository implements PerfilRepositoryInterface
{
    public function crearParaUsuario(int $idUsuario, array $datos = []): Perfil
    {
        return Perfil::query()->create(array_merge([
            'id_usuario' => $idUsuario,
            'titular' => null,
            'resumen' => null,
            'ubicacion' => null,
        ], $datos));
    }

    public function obtenerPorUsuarioConDetalles(int $idUsuario): Perfil
    {
        return Perfil::query()
            ->with(['enlaces', 'formaciones', 'experiencias', 'habilidades', 'idiomas'])
            ->where('id_usuario', $idUsuario)
            ->firstOrFail();
    }

    public function buscarPorUsuarioId(int $idUsuario): ?Perfil
    {
        return Perfil::query()
            ->with(['enlaces', 'formaciones', 'experiencias', 'habilidades', 'idiomas'])
            ->where('id_usuario', $idUsuario)
            ->first();
    }

    public function actualizar(Perfil $perfil, array $datos): Perfil
    {
        $perfil->update($datos);

        return $perfil->fresh(['enlaces', 'formaciones', 'experiencias', 'habilidades', 'idiomas']);
    }

    public function sincronizarHabilidades(Perfil $perfil, array $habilidadesPivot): Perfil
    {
        $perfil->habilidades()->sync($habilidadesPivot);

        return $perfil->fresh(['enlaces', 'formaciones', 'experiencias', 'habilidades', 'idiomas']);
    }

    public function sincronizarIdiomas(Perfil $perfil, array $idiomasPivot): Perfil
    {
        $perfil->idiomas()->sync($idiomasPivot);

        return $perfil->fresh(['enlaces', 'formaciones', 'experiencias', 'habilidades', 'idiomas']);
    }
}
