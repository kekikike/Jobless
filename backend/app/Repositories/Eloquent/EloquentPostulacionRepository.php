<?php

namespace App\Repositories\Eloquent;

use App\Models\EtapaPostulacion;
use App\Models\Postulacion;
use App\Repositories\Contracts\PostulacionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentPostulacionRepository implements PostulacionRepositoryInterface
{
    public function listarPorUsuario(int $idUsuario): Collection
    {
        return Postulacion::with(['oferta.empresa', 'oferta.modalidad', 'oferta.habilidades', 'carta', 'etapa', 'historial.etapa'])
            ->where('id_usuario', $idUsuario)
            ->orderByDesc('fecha_actualizacion')
            ->get();
    }

    public function buscarPorId(int $idPostulacion): ?Postulacion
    {
        return Postulacion::with(['oferta.empresa', 'oferta.modalidad', 'oferta.habilidades', 'carta', 'etapa', 'historial.etapa'])
            ->find($idPostulacion);
    }

    public function buscarPorUsuarioYOferta(int $idUsuario, int $idOferta): ?Postulacion
    {
        return Postulacion::where('id_usuario', $idUsuario)
            ->where('id_oferta', $idOferta)
            ->first();
    }

    public function crear(array $datos): Postulacion
    {
        return Postulacion::create($datos)
            ->load(['oferta.empresa', 'oferta.modalidad', 'oferta.habilidades', 'carta', 'etapa', 'historial.etapa']);
    }

    public function actualizar(Postulacion $postulacion, array $datos): Postulacion
    {
        $postulacion->update(array_merge($datos, ['fecha_actualizacion' => now()]));

        return $postulacion->refresh()
            ->load(['oferta.empresa', 'oferta.modalidad', 'oferta.habilidades', 'carta', 'etapa', 'historial.etapa']);
    }

    public function eliminar(Postulacion $postulacion): void
    {
        $postulacion->delete();
    }

    public function contarPorEstadoUsuario(int $idUsuario): array
    {
        $etapas = EtapaPostulacion::orderBy('orden')->pluck('nombre')->all();
        $conteos = array_fill_keys($etapas, 0);

        $rows = DB::table('postulaciones')
            ->join('etapas_postulacion', 'etapas_postulacion.id_etapa', '=', 'postulaciones.id_etapa')
            ->where('postulaciones.id_usuario', $idUsuario)
            ->select('etapas_postulacion.nombre as estado', DB::raw('COUNT(*) as total'))
            ->groupBy('etapas_postulacion.nombre')
            ->get();

        foreach ($rows as $row) {
            $conteos[$row->estado] = (int) $row->total;
        }

        return $conteos;
    }
}
