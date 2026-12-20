<?php

namespace App\Services;

use App\Adapters\Contracts\AIProviderInterface;
use App\Models\Habilidad;
use App\Models\OfertaLaboral;
use App\Models\SugerenciaProyecto;
use App\Models\Usuario;
use App\Repositories\Contracts\AnalisisAfinidadRepositoryInterface;
use App\Repositories\Contracts\HabilidadRepositoryInterface;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use App\Repositories\Contracts\ProyectoPortafolioRepositoryInterface;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use Throwable;

class AnalisisIAService
{
    public function __construct(
        private readonly AIProviderInterface $aiProvider,
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
        private readonly HabilidadRepositoryInterface $habilidadRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
        private readonly ProyectoPortafolioRepositoryInterface $proyectoRepository,
        private readonly AnalisisAfinidadRepositoryInterface $analisisRepository,
        private readonly RegistroErrorRepositoryInterface $errorRepository,
    ) {}

    /**
     * Extrae tecnologías demandadas por una vacante (RF-11) y las guarda en `habilidad_oferta`.
     */
    public function extraerHabilidadesDeOferta(OfertaLaboral $oferta, bool $usarIA = false): OfertaLaboral
    {
        $catalogo = $this->habilidadRepository->buscarCatalogo();
        $textoCompleto = mb_strtolower($oferta->titulo.' '.$oferta->descripcion);

        $detectadas = [];

        foreach ($catalogo as $habilidad) {
            $nombre = mb_strtolower($habilidad->nombre);
            $pattern = '/(?<![a-z0-9])'.preg_quote($nombre, '/').'(?![a-z0-9])/i';
            if (preg_match($pattern, $textoCompleto)) {
                $detectadas[$habilidad->id_habilidad] = ['obligatoria' => true];
            }
        }

        if ($usarIA) {
            try {
                $nombresCatalogo = $catalogo->pluck('nombre')->implode(', ');
                $prompt = sprintf(
                    "Extrae las tecnologías requeridas en esta oferta laboral. Devuelve SOLO un JSON con la clave \"habilidades\" (array de strings) usando preferentemente nombres de este catálogo: [%s].\n\nTítulo: %s\nDescripción: %s",
                    $nombresCatalogo,
                    $oferta->titulo,
                    mb_substr($oferta->descripcion, 0, 1400)
                );

                $respuesta = $this->aiProvider->generarJson($prompt, ['max_tokens' => 300]);
                $sugeridas = $respuesta['habilidades'] ?? [];

                if (is_array($sugeridas)) {
                    $mapaCatalogo = $catalogo->keyBy(fn (Habilidad $h) => mb_strtolower($h->nombre));
                    $aliases = [
                        'vue' => 'vue.js',
                        'vuejs' => 'vue.js',
                        'node' => 'node.js',
                        'nodejs' => 'node.js',
                        'express' => 'express.js',
                        'tailwind' => 'tailwind css',
                        'tailwindcss' => 'tailwind css',
                        'postgres' => 'postgresql',
                        'gcp' => 'google cloud platform',
                        'azure' => 'microsoft azure',
                        'dotnet' => '.net core',
                        '.net' => '.net core',
                        'html' => 'html5',
                        'css' => 'css3',
                    ];
                    foreach ($sugeridas as $nombreSkill) {
                        if (! is_string($nombreSkill)) {
                            continue;
                        }
                        $clave = mb_strtolower(trim($nombreSkill));
                        $clave = $aliases[$clave] ?? $clave;
                        if (isset($mapaCatalogo[$clave])) {
                            $detectadas[$mapaCatalogo[$clave]->id_habilidad] = ['obligatoria' => true];
                        }
                    }
                }
            } catch (Throwable $e) {
                $this->errorRepository->registrar([
                    'id_tarea' => null,
                    'tipo' => 'ia',
                    'mensaje' => 'Error al extraer habilidades con Gemini: '.$e->getMessage(),
                    'intento' => 1,
                    'fecha' => now(),
                    'resuelto' => false,
                ]);
            }
        }

        if ($detectadas !== []) {
            return $this->ofertaRepository->sincronizarHabilidades($oferta, $detectadas);
        }

        return $oferta->load(['fuente', 'empresa', 'modalidad', 'habilidades']);
    }

    /**
     * Calcula afinidad (calculos_afinidad), brechas (brechas_habilidad) y sugerencias (sugerencias_proyecto).
     * Persiste el resultado en BD para ser amigable con la cuota de Gemini.
     *
     * @return array<string, mixed>
     */
    public function analizarAfinidad(Usuario $usuario, OfertaLaboral $oferta, bool $forzarIA = false): array
    {
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        $oferta->loadMissing(['empresa', 'modalidad', 'habilidades']);

        if ($oferta->habilidades->isEmpty()) {
            $oferta = $this->extraerHabilidadesDeOferta($oferta, false);
        }

        $existente = $this->analisisRepository->buscarPorPerfilYOferta($perfil->id_perfil, $oferta->id_oferta);

        $skillsUsuarioIds = $perfil->habilidades->pluck('id_habilidad')->all();
        $coincidentes = [];
        $faltantes = [];
        $brechasPivot = [];
        $prioridad = 1;

        foreach ($oferta->habilidades as $skillOferta) {
            if (in_array($skillOferta->id_habilidad, $skillsUsuarioIds, true)) {
                $coincidentes[] = $skillOferta->nombre;
            } else {
                $faltantes[] = $skillOferta->nombre;
                $brechasPivot[$skillOferta->id_habilidad] = ['prioridad' => $prioridad++];
            }
        }

        $proyectosSugeridos = $this->calcularYGuardarSugerencias($usuario, $oferta);

        $totalRequeridas = count($coincidentes) + count($faltantes);
        $porcentaje = $totalRequeridas > 0
            ? round((count($coincidentes) / $totalRequeridas) * 100, 2)
            : 50.0;

        if ($existente && ! $forzarIA) {
            $faltantesPrevios = $existente->brechas->pluck('nombre')->values()->all();
            sort($faltantesPrevios);
            $faltantesActuales = $faltantes;
            sort($faltantesActuales);

            $cambioPerfil = round((float) $existente->porcentaje, 2) !== $porcentaje
                || $faltantesPrevios !== $faltantesActuales;

            if (! $cambioPerfil) {
                return [
                    'id_afinidad' => $existente->id_afinidad,
                    'id_perfil' => $existente->id_perfil,
                    'id_oferta' => $existente->id_oferta,
                    'porcentaje_afinidad' => (int) round($existente->porcentaje),
                    'habilidades_coincidentes' => $coincidentes,
                    'habilidades_faltantes' => $existente->brechas->pluck('nombre')->values()->all(),
                    'proyectos_sugeridos' => $proyectosSugeridos,
                    'resumen_ia' => $existente->resumen_ia,
                    'usado_llm' => (bool) $existente->usado_llm,
                    'fecha_calculo' => $existente->fecha_calculo?->toIso8601String(),
                ];
            }

            $resumenActualizado = $existente->usado_llm
                ? $existente->resumen_ia
                : $this->generarResumenLocal((int) round($porcentaje), $coincidentes, $faltantes, $proyectosSugeridos);

            $actualizado = $this->analisisRepository->guardarPorPerfilYOferta(
                $perfil->id_perfil,
                $oferta->id_oferta,
                [
                    'porcentaje' => $porcentaje,
                    'resumen_ia' => $resumenActualizado,
                    'usado_llm' => (bool) $existente->usado_llm,
                ],
                $brechasPivot
            );

            return [
                'id_afinidad' => $actualizado->id_afinidad,
                'id_perfil' => $actualizado->id_perfil,
                'id_oferta' => $actualizado->id_oferta,
                'porcentaje_afinidad' => (int) round($actualizado->porcentaje),
                'habilidades_coincidentes' => $coincidentes,
                'habilidades_faltantes' => $faltantes,
                'proyectos_sugeridos' => $proyectosSugeridos,
                'resumen_ia' => $actualizado->resumen_ia,
                'usado_llm' => (bool) $actualizado->usado_llm,
                'fecha_calculo' => $actualizado->fecha_calculo?->toIso8601String(),
            ];
        }

        $resumenIA = null;
        $usadoLLM = false;
        $debeUsarLLM = $forzarIA || (! $existente && filled(config('services.gemini.key')));

        if ($debeUsarLLM) {
            try {
                $prompt = sprintf(
                    "Eres un asesor de carrera tech conciso. En máximo 3 frases en español, da una recomendación práctica para postular a \"%s\" en \"%s\".\nAfinidad: %.0f%%.\nSkills que cumple: %s.\nBrechas: %s.\nProyectos sugeridos: %s.",
                    $oferta->titulo,
                    $oferta->empresa?->nombre ?? 'la empresa',
                    $porcentaje,
                    $coincidentes !== [] ? implode(', ', $coincidentes) : 'ninguna registrada',
                    $faltantes !== [] ? implode(', ', $faltantes) : 'ninguna',
                    $proyectosSugeridos !== [] ? implode(', ', array_column($proyectosSugeridos, 'titulo')) : 'ninguno'
                );

                $resumenIA = $this->aiProvider->generarTexto($prompt, ['max_tokens' => 240, 'temperature' => 0.35]);
                $usadoLLM = true;
            } catch (Throwable $e) {
                $this->errorRepository->registrar([
                    'id_tarea' => null,
                    'tipo' => 'ia',
                    'mensaje' => 'Error al analizar afinidad con Gemini: '.$e->getMessage(),
                    'intento' => 1,
                    'fecha' => now(),
                    'resuelto' => false,
                ]);
            }
        }

        if ($resumenIA === null) {
            $resumenIA = $this->generarResumenLocal((int) round($porcentaje), $coincidentes, $faltantes, $proyectosSugeridos);
        }

        $guardado = $this->analisisRepository->guardarPorPerfilYOferta(
            $perfil->id_perfil,
            $oferta->id_oferta,
            [
                'porcentaje' => $porcentaje,
                'resumen_ia' => $resumenIA,
                'usado_llm' => $usadoLLM,
            ],
            $brechasPivot
        );

        return [
            'id_afinidad' => $guardado->id_afinidad,
            'id_perfil' => $guardado->id_perfil,
            'id_oferta' => $guardado->id_oferta,
            'porcentaje_afinidad' => (int) round($guardado->porcentaje),
            'habilidades_coincidentes' => $coincidentes,
            'habilidades_faltantes' => $faltantes,
            'proyectos_sugeridos' => $proyectosSugeridos,
            'resumen_ia' => $guardado->resumen_ia,
            'usado_llm' => (bool) $guardado->usado_llm,
            'fecha_calculo' => $guardado->fecha_calculo?->toIso8601String(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function calcularYGuardarSugerencias(Usuario $usuario, OfertaLaboral $oferta): array
    {
        $proyectos = $this->proyectoRepository->listarPorUsuario($usuario->id_usuario);
        $skillsOfertaIds = $oferta->habilidades->pluck('id_habilidad')->all();
        $totalOferta = max(count($skillsOfertaIds), 1);

        $sugerencias = [];

        foreach ($proyectos as $proyecto) {
            $coincidentes = $proyecto->habilidades
                ->filter(fn (Habilidad $h) => in_array($h->id_habilidad, $skillsOfertaIds, true));

            $cantidad = $coincidentes->count();
            $puntaje = round(($cantidad / $totalOferta) * 100, 2);
            $nombres = $coincidentes->pluck('nombre')->values()->all();
            $justificacion = $cantidad > 0
                ? 'Evidencia experiencia directa en: '.implode(', ', $nombres).'.'
                : 'Proyecto general del portafolio útil como muestra de desarrollo.';

            SugerenciaProyecto::updateOrCreate(
                [
                    'id_oferta' => $oferta->id_oferta,
                    'id_proyecto' => $proyecto->id_proyecto,
                ],
                [
                    'puntaje' => $puntaje,
                    'justificacion' => $justificacion,
                    'fecha' => now(),
                ]
            );

            $sugerencias[] = [
                'id_proyecto' => $proyecto->id_proyecto,
                'titulo' => $proyecto->nombre,
                'url' => $proyecto->url,
                'coincidencias' => $cantidad,
                'puntaje' => $puntaje,
                'justificacion' => $justificacion,
                'tecnologias_relevantes' => $nombres,
            ];
        }

        usort($sugerencias, fn (array $a, array $b) => $b['coincidencias'] <=> $a['coincidencias']);

        return array_slice($sugerencias, 0, 3);
    }

    /**
     * @param  array<int, string>  $coincidentes
     * @param  array<int, string>  $faltantes
     * @param  array<int, array<string, mixed>>  $proyectos
     */
    private function generarResumenLocal(int $porcentaje, array $coincidentes, array $faltantes, array $proyectos): string
    {
        $partes = ["Tu afinidad técnica estimada con esta vacante es del {$porcentaje}%."];

        if ($coincidentes !== []) {
            $partes[] = 'Destacas en: '.implode(', ', $coincidentes).'.';
        }
        if ($faltantes !== []) {
            $partes[] = 'Conviene reforzar: '.implode(', ', $faltantes).'.';
        }
        if ($proyectos !== []) {
            $partes[] = 'Proyecto recomendado: '.$proyectos[0]['titulo'].'.';
        }

        return implode(' ', $partes);
    }
}
