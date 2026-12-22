<?php

namespace App\Services;

use App\Adapters\Contracts\ScraperInterface;
use App\Models\Empresa;
use App\Models\FuentePortal;
use App\Models\Modalidad;
use App\Models\OfertaLaboral;
use App\Models\TareaIngesta;
use App\Models\Usuario;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use App\Services\Ingesta\RegistroConectores;
use App\Services\Ingesta\UtilIngesta;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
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
        private readonly RegistroConectores $registroConectores,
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
                'idioma' => UtilIngesta::detectarIdioma(
                    (string) ($normalizada['titulo'] ?? ''),
                    (string) ($normalizada['descripcion'] ?? '')
                ),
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
     * Ingiere todas las vacantes de una fuente usando su conector directo.
     * Si no hay conector, cae a Firecrawl sobre la URL base.
     *
     * @return array{extraidas: int, creadas: int, duplicadas: int, errores: int, tarea: TareaIngesta}
     */
    public function ingerirFuente(FuentePortal $fuente, bool $usarIA = false): array
    {
        $limite = max(1, (int) config('services.ingesta.max_ofertas_por_fuente', 30));

        $tarea = TareaIngesta::create([
            'id_fuente' => $fuente->id_fuente,
            'fecha_inicio' => now(),
            'estado' => 'en_progreso',
            'ofertas_extraidas' => 0,
            'ofertas_nuevas' => 0,
        ]);

        $extraidas = 0;
        $creadas = 0;
        $duplicadas = 0;
        $errores = 0;

        try {
            $conector = $this->registroConectores->resolver($fuente);

            if ($conector !== null) {
                $ofertas = $conector->obtenerOfertas($fuente, $limite);
            } else {
                $crudo = $this->scraper->scrape((string) $fuente->url_base);
                $normalizada = $this->normalizador->normalizarOfertaDesdeMarkdown($crudo);
                $ofertas = [[
                    'titulo' => $normalizada['titulo'] ?? '',
                    'empresa' => $normalizada['empresa'] ?? '',
                    'modalidad' => $normalizada['modalidad'] ?? 'local',
                    'descripcion' => $normalizada['descripcion'] ?? '',
                    'salario_min' => $normalizada['salario_min'] ?? null,
                    'salario_max' => $normalizada['salario_max'] ?? null,
                    'moneda' => $normalizada['moneda'] ?? null,
                    'fecha_publicacion' => $normalizada['fecha_publicacion'] ?? null,
                    'url_origen' => $normalizada['url_origen'] ?? $fuente->url_base,
                    'etiquetas' => [],
                ]];
            }

            $extraidas = count($ofertas);

            foreach ($ofertas as $datos) {
                try {
                    $estado = $this->persistirOferta($datos, $fuente, $usarIA);
                    if ($estado === 'creada') {
                        $creadas++;
                    } else {
                        $duplicadas++;
                    }
                } catch (Throwable $e) {
                    $errores++;
                    $titulo = is_array($datos) && is_scalar($datos['titulo'] ?? null)
                        ? (string) $datos['titulo']
                        : 'sin título';
                    $this->errorRepository->registrar([
                        'id_tarea' => $tarea->id_tarea,
                        'tipo' => 'ingesta',
                        'mensaje' => "Oferta omitida ({$titulo}): ".$e->getMessage(),
                        'intento' => 1,
                        'fecha' => now(),
                        'resuelto' => false,
                    ]);
                }
            }

            $tarea->update([
                'fecha_fin' => now(),
                'estado' => 'completada',
                'ofertas_extraidas' => $extraidas,
                'ofertas_nuevas' => $creadas,
            ]);
        } catch (Throwable $e) {
            $tarea->update([
                'fecha_fin' => now(),
                'estado' => 'fallida',
            ]);

            $this->errorRepository->registrar([
                'id_tarea' => $tarea->id_tarea,
                'tipo' => 'ingesta',
                'mensaje' => "Fuente {$fuente->nombre}: ".$e->getMessage(),
                'intento' => 1,
                'fecha' => now(),
                'resuelto' => false,
            ]);

            throw $e;
        }

        return [
            'extraidas' => $extraidas,
            'creadas' => $creadas,
            'duplicadas' => $duplicadas,
            'errores' => $errores,
            'tarea' => $tarea->refresh(),
        ];
    }

    /**
     * Valida, deduplica y persiste una vacante extraída por un conector.
     *
     * @param  array<string, mixed>  $datos
     * @return 'creada'|'duplicada'
     */
    private function persistirOferta(array $datos, ?FuentePortal $fuente, bool $usarIA): string
    {
        $titulo = UtilIngesta::limpiarLinea(is_scalar($datos['titulo'] ?? null) ? (string) $datos['titulo'] : '', 150);
        if ($titulo === '') {
            throw new RuntimeException('La vacante no tiene título.');
        }

        $urlOrigen = UtilIngesta::normalizarUrl(is_scalar($datos['url_origen'] ?? null) ? (string) $datos['url_origen'] : null);
        if ($urlOrigen === null) {
            throw new RuntimeException('La vacante no tiene una URL de origen válida.');
        }

        $empresaNombre = UtilIngesta::limpiarLinea(
            is_scalar($datos['empresa'] ?? null) ? (string) $datos['empresa'] : '',
            120
        ) ?: 'Empresa confidencial';

        $modalidadNombre = strtolower(trim(
            is_scalar($datos['modalidad'] ?? null) ? (string) $datos['modalidad'] : 'local'
        ));
        if (! in_array($modalidadNombre, ['remoto', 'hibrido', 'local', 'freelance'], true)) {
            $modalidadNombre = 'local';
        }

        $descripcionOriginal = trim(is_scalar($datos['descripcion'] ?? null) ? (string) $datos['descripcion'] : '');
        $idioma = UtilIngesta::detectarIdioma($titulo, $descripcionOriginal);

        $descripcion = $descripcionOriginal;
        if ($descripcion === '') {
            $descripcion = $titulo.' en '.$empresaNombre.'. Vacante publicada en '.($fuente?->nombre ?? 'el portal');
        }

        $empresa = Empresa::firstOrCreate(['nombre' => $empresaNombre]);
        $modalidad = Modalidad::firstOrCreate(['nombre' => $modalidadNombre]);

        $hash = $this->deduplicador->generarHash($titulo, $empresa->nombre, $urlOrigen);
        if ($this->deduplicador->buscarDuplicado($hash) !== null) {
            return 'duplicada';
        }

        $min = is_numeric($datos['salario_min'] ?? null) ? (float) $datos['salario_min'] : null;
        $max = is_numeric($datos['salario_max'] ?? null) ? (float) $datos['salario_max'] : null;
        $min = $min !== null && $min > 0 ? $min : null;
        $max = $max !== null && $max > 0 ? $max : null;
        $moneda = ($min !== null || $max !== null)
            ? UtilIngesta::normalizarMoneda(is_scalar($datos['moneda'] ?? null) ? (string) $datos['moneda'] : null)
            : null;

        $etiquetas = is_array($datos['etiquetas'] ?? null) ? $datos['etiquetas'] : [];

        $oferta = $this->ofertaRepository->crear([
            'id_fuente' => $fuente?->id_fuente,
            'id_empresa' => $empresa->id_empresa,
            'id_modalidad' => $modalidad->id_modalidad,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'idioma' => $idioma,
            'salario_min' => $min,
            'salario_max' => $max,
            'moneda' => $moneda,
            'fecha_publicacion' => UtilIngesta::fechaDesde($datos['fecha_publicacion'] ?? null),
            'fecha_extraccion' => now(),
            'url_origen' => $urlOrigen,
            'hash_unico' => $hash,
            'vigente' => true,
        ]);

        $this->analisisIAService->extraerHabilidadesDeOferta($oferta, $usarIA, $etiquetas);

        return 'creada';
    }

    /**
     * Ejecuta la ingesta sobre todas las fuentes activas (o una fuente específica).
     *
     * @return array{fuentes: int, procesadas: int, extraidas: int, creadas: int, duplicadas: int, errores: int}
     */
    public function ejecutarFuentes(?int $idFuente = null, ?bool $usarIA = null, ?Usuario $usuario = null): array
    {
        if ($idFuente !== null) {
            $fuente = $this->fuenteRepository->buscarPorId($idFuente);
            if ($fuente !== null && $usuario !== null) {
                Gate::forUser($usuario)->authorize('view', $fuente);
            }
            $fuentes = collect([$fuente])->filter();
        } else {
            $fuentes = $this->fuenteRepository->listarActivas($usuario);
        }

        $activarIA = $usarIA ?? (bool) config('services.ingesta.usar_ia_por_defecto', false);

        $resumen = [
            'fuentes' => 0,
            'procesadas' => 0,
            'extraidas' => 0,
            'creadas' => 0,
            'duplicadas' => 0,
            'errores' => 0,
        ];

        foreach ($fuentes as $fuente) {
            $resumen['fuentes']++;
            try {
                $resultado = $this->ingerirFuente($fuente, $activarIA);
                $resumen['extraidas'] += $resultado['extraidas'];
                $resumen['procesadas'] += $resultado['creadas'] + $resultado['duplicadas'];
                $resumen['creadas'] += $resultado['creadas'];
                $resumen['duplicadas'] += $resultado['duplicadas'];
                $resumen['errores'] += $resultado['errores'];
            } catch (Throwable) {
                $resumen['errores']++;
            }
        }

        return $resumen;
    }
}
