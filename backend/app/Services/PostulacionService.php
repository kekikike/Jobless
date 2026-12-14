<?php

namespace App\Services;

use App\Models\EtapaPostulacion;
use App\Models\HistorialEtapa;
use App\Models\OfertaLaboral;
use App\Models\Postulacion;
use App\Models\Usuario;
use App\Repositories\Contracts\PostulacionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PostulacionService
{
    public function __construct(
        private readonly PostulacionRepositoryInterface $postulacionRepository,
    ) {}

    /** @return Collection<int, Postulacion> */
    public function listarPorUsuario(Usuario $usuario): Collection
    {
        return $this->postulacionRepository->listarPorUsuario($usuario->id_usuario);
    }

    /**
     * Retorna las postulaciones agrupadas por las etapas del tablero Kanban (RF-20).
     *
     * @return array<string, array<int, Postulacion>>
     */
    public function obtenerTableroKanban(Usuario $usuario): array
    {
        $etapas = EtapaPostulacion::orderBy('orden')->pluck('nombre')->all();
        $tablero = array_fill_keys($etapas, []);

        $postulaciones = $this->postulacionRepository->listarPorUsuario($usuario->id_usuario);

        foreach ($postulaciones as $postulacion) {
            $nombreEtapa = $postulacion->etapa?->nombre ?? 'postulado';
            $tablero[$nombreEtapa][] = $postulacion;
        }

        return $tablero;
    }

    /** @param array<string, mixed> $datos */
    public function crear(Usuario $usuario, OfertaLaboral $oferta, array $datos = []): Postulacion
    {
        $existente = $this->postulacionRepository->buscarPorUsuarioYOferta($usuario->id_usuario, $oferta->id_oferta);

        if ($existente) {
            throw ValidationException::withMessages([
                'id_oferta' => ['Ya tienes una postulación registrada para esta oferta laboral.'],
            ]);
        }

        $etapa = $this->resolverEtapa($datos['estado'] ?? null, $datos['id_etapa'] ?? null);

        $postulacion = $this->postulacionRepository->crear([
            'id_usuario' => $usuario->id_usuario,
            'id_oferta' => $oferta->id_oferta,
            'id_carta' => $datos['id_carta'] ?? null,
            'id_etapa' => $etapa->id_etapa,
            'fecha_postulacion' => now(),
            'fecha_actualizacion' => now(),
            'notas' => $datos['notas'] ?? null,
        ]);

        HistorialEtapa::create([
            'id_postulacion' => $postulacion->id_postulacion,
            'id_etapa' => $etapa->id_etapa,
            'fecha_cambio' => now(),
        ]);

        return $postulacion->refresh()->load(['oferta.empresa', 'oferta.modalidad', 'oferta.habilidades', 'carta', 'etapa', 'historial.etapa']);
    }

    /** @param array<string, mixed> $datos */
    public function actualizarEstado(Postulacion $postulacion, array $datos): Postulacion
    {
        $cambios = [];
        $nuevaEtapa = null;

        if (! empty($datos['estado']) || ! empty($datos['id_etapa'])) {
            $nuevaEtapa = $this->resolverEtapa($datos['estado'] ?? null, $datos['id_etapa'] ?? null);
            $cambios['id_etapa'] = $nuevaEtapa->id_etapa;
        }

        if (array_key_exists('notas', $datos)) {
            $cambios['notas'] = $datos['notas'];
        }

        if (array_key_exists('id_carta', $datos)) {
            $cambios['id_carta'] = $datos['id_carta'];
        }

        $etapaAnteriorId = $postulacion->id_etapa;
        $actualizada = $this->postulacionRepository->actualizar($postulacion, $cambios);

        if ($nuevaEtapa && $nuevaEtapa->id_etapa !== $etapaAnteriorId) {
            HistorialEtapa::create([
                'id_postulacion' => $actualizada->id_postulacion,
                'id_etapa' => $nuevaEtapa->id_etapa,
                'fecha_cambio' => now(),
            ]);
            $actualizada->load('historial.etapa');
        }

        return $actualizada;
    }

    public function eliminar(Postulacion $postulacion): void
    {
        $this->postulacionRepository->eliminar($postulacion);
    }

    private function resolverEtapa(?string $nombre, ?int $idEtapa): EtapaPostulacion
    {
        if ($idEtapa) {
            return EtapaPostulacion::findOrFail($idEtapa);
        }

        if ($nombre) {
            return EtapaPostulacion::where('nombre', $nombre)->firstOrFail();
        }

        return EtapaPostulacion::orderBy('orden')->firstOrFail();
    }
}
