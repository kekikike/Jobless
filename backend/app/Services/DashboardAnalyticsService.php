<?php

namespace App\Services;

use App\Models\Usuario;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Repositories\Contracts\PostulacionRepositoryInterface;

class DashboardAnalyticsService
{
    public function __construct(
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
        private readonly PostulacionRepositoryInterface $postulacionRepository,
    ) {}

    /**
     * Consolida métricas del mercado (RF-12, RF-22, RF-23) y avance personal (RF-24).
     *
     * @return array<string, mixed>
     */
    public function obtenerResumen(Usuario $usuario, ?int $dias = null): array
    {
        $totalOfertas = $this->ofertaRepository->contarVigentes();
        $topTecnologias = $this->ofertaRepository->topTecnologiasDemandadas(10, $dias);
        $modalidades = $this->ofertaRepository->distribucionPorModalidad();
        $postulacionesPorEstado = $this->postulacionRepository->contarPorEstadoUsuario($usuario->id_usuario);
        $totalPostulaciones = array_sum($postulacionesPorEstado);

        $enProceso = ($postulacionesPorEstado['en_revision'] ?? 0) + ($postulacionesPorEstado['entrevista'] ?? 0);
        $tasaEntrevista = $totalPostulaciones > 0
            ? (int) round((($postulacionesPorEstado['entrevista'] ?? 0) + ($postulacionesPorEstado['oferta'] ?? 0)) / $totalPostulaciones * 100)
            : 0;

        return [
            'mercado' => [
                'total_ofertas_vigentes' => $totalOfertas,
                'top_tecnologias' => $topTecnologias->map(fn ($row) => [
                    'id_habilidad' => (int) $row->id_habilidad,
                    'nombre' => (string) $row->nombre,
                    'tipo' => (string) $row->tipo,
                    'total_ofertas' => (int) $row->total_ofertas,
                    'porcentaje' => $totalOfertas > 0 ? (int) round(((int) $row->total_ofertas / $totalOfertas) * 100) : 0,
                ])->values()->all(),
                'modalidades' => $modalidades->map(fn ($row) => [
                    'modalidad' => (string) $row->modalidad,
                    'total' => (int) $row->total,
                    'porcentaje' => $totalOfertas > 0 ? (int) round(((int) $row->total / $totalOfertas) * 100) : 0,
                ])->values()->all(),
            ],
            'personal' => [
                'total_postulaciones' => $totalPostulaciones,
                'en_proceso' => $enProceso,
                'ofertas_recibidas' => $postulacionesPorEstado['oferta'] ?? 0,
                'tasa_entrevista' => $tasaEntrevista,
                'por_estado' => $postulacionesPorEstado,
            ],
        ];
    }
}
