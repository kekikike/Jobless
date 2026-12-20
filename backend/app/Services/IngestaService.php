<?php

namespace App\Services;

use App\Adapters\Contracts\ScraperInterface;
use App\Models\Empresa;
use App\Models\FuentePortal;
use App\Models\Modalidad;
use App\Models\OfertaLaboral;
use App\Models\TareaIngesta;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use Throwable;

class IngestaService
{
    public function __construct(
        private readonly ScraperInterface $scraper,
        private readonly NormalizadorService $normalizador,
        private readonly DeduplicadorService $deduplicador,
        private readonly AnalisisIAService $analisisIAService,
        private readonly FuentePortalRepositoryInterface $fuenteRepository,
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
        private readonly RegistroErrorRepositoryInterface $errorRepository,
    ) {}

    /**
     * Rastrea una URL puntual con Firecrawl, registra TareaIngesta, normaliza, deduplica y extrae skills.
     *
     * @return array{estado: string, oferta: OfertaLaboral, tarea: TareaIngesta}
     */
    public function ingerirUrl(string $url, ?FuentePortal $fuente = null, bool $usarIA = false): array
    {
        $tarea = TareaIngesta::create([
            'id_fuente' => $fuente?->id_fuente,
            'fecha_inicio' => now(),
            'estado' => 'en_progreso',
            'ofertas_extraidas' => 0,
            'ofertas_nuevas' => 0,
        ]);

        try {
            $crudo = $this->scraper->scrape($url);
            $normalizada = $this->normalizador->normalizarOfertaDesdeMarkdown($crudo);

            $empresa = Empresa::firstOrCreate(['nombre' => $normalizada['empresa']]);
            $modalidad = Modalidad::firstOrCreate(['nombre' => $normalizada['modalidad']]);

            $hash = $this->deduplicador->generarHash(
                (string) $normalizada['titulo'],
                $empresa->nombre,
                (string) $normalizada['url_origen']
            );

            $existente = $this->deduplicador->buscarDuplicado($hash);

            if ($existente) {
                $tarea->update([
                    'fecha_fin' => now(),
                    'estado' => 'completada',
                    'ofertas_extraidas' => 1,
                    'ofertas_nuevas' => 0,
                ]);

                return [
                    'estado' => 'duplicada',
                    'oferta' => $existente,
                    'tarea' => $tarea->refresh(),
                ];
            }

            $oferta = $this->ofertaRepository->crear([
                'id_fuente' => $fuente?->id_fuente,
                'id_empresa' => $empresa->id_empresa,
                'id_modalidad' => $modalidad->id_modalidad,
                'titulo' => $normalizada['titulo'],
                'descripcion' => $normalizada['descripcion'],
                'salario_min' => $normalizada['salario_min'],
                'salario_max' => $normalizada['salario_max'],
                'moneda' => $normalizada['moneda'],
                'fecha_publicacion' => $normalizada['fecha_publicacion'],
                'fecha_extraccion' => $normalizada['fecha_extraccion'],
                'url_origen' => $normalizada['url_origen'],
                'hash_unico' => $hash,
                'vigente' => true,
            ]);

            $oferta = $this->analisisIAService->extraerHabilidadesDeOferta($oferta, $usarIA);

            $tarea->update([
                'fecha_fin' => now(),
                'estado' => 'completada',
                'ofertas_extraidas' => 1,
                'ofertas_nuevas' => 1,
            ]);

            return [
                'estado' => 'creada',
                'oferta' => $oferta,
                'tarea' => $tarea->refresh(),
            ];
        } catch (Throwable $e) {
            $tarea->update([
                'fecha_fin' => now(),
                'estado' => 'fallida',
            ]);

            $this->errorRepository->registrar([
                'id_tarea' => $tarea->id_tarea,
                'tipo' => 'ingesta',
                'mensaje' => $e->getMessage(),
                'intento' => 1,
                'fecha' => now(),
                'resuelto' => false,
            ]);

            throw $e;
        }
    }

    /**
     * Ejecuta la ingesta sobre todas las fuentes activas (o una fuente específica).
     *
     * @return array{procesadas: int, creadas: int, duplicadas: int, errores: int}
     */
    public function ejecutarFuentes(?int $idFuente = null, ?bool $usarIA = null): array
    {
        $fuentes = $idFuente
            ? collect([$this->fuenteRepository->buscarPorId($idFuente)])->filter()
            : $this->fuenteRepository->listarActivas();

        $activarIA = $usarIA ?? filled(config('services.gemini.key'));

        $resumen = [
            'procesadas' => 0,
            'creadas' => 0,
            'duplicadas' => 0,
            'errores' => 0,
        ];

        foreach ($fuentes as $fuente) {
            $resumen['procesadas']++;
            try {
                $resultado = $this->ingerirUrl($fuente->url_base, $fuente, $activarIA);
                if ($resultado['estado'] === 'creada') {
                    $resumen['creadas']++;
                } else {
                    $resumen['duplicadas']++;
                }
            } catch (Throwable) {
                $resumen['errores']++;
            }
        }

        return $resumen;
    }
}
