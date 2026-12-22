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
use Illuminate\Support\Collection;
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
     *
     * @param  array<int, mixed>  $etiquetas  Etiquetas o skills textuales aportadas por el conector.
     */
    public function extraerHabilidadesDeOferta(OfertaLaboral $oferta, bool $usarIA = false, array $etiquetas = []): OfertaLaboral
    {
        $catalogo = $this->habilidadRepository->buscarCatalogo();
        $etiquetasLimpias = array_values(array_unique(array_filter(array_map(
            fn ($etiqueta) => is_scalar($etiqueta) ? mb_strtolower(trim((string) $etiqueta)) : '',
            $etiquetas
        ))));

        $textoCompleto = mb_strtolower(
            $oferta->titulo.' '.$oferta->descripcion.' '.implode(' ', $etiquetasLimpias)
        );
        $textoBusqueda = preg_replace('/\s+/u', ' ', $textoCompleto) ?? $textoCompleto;

        $detectadas = $this->detectarHabilidadesLocales($catalogo, $textoBusqueda, $etiquetasLimpias);

        if ($usarIA) {
            try {
                $nombresCatalogo = $catalogo->pluck('nombre')->implode(', ');
                $prompt = sprintf(
                    "Extrae las tecnologías requeridas en esta oferta laboral. Devuelve SOLO un JSON con la clave \"habilidades\" (array de strings) usando preferentemente nombres de este catálogo: [%s].\n\nTítulo: %s\nEtiquetas: %s\nDescripción: %s",
                    $nombresCatalogo,
                    $oferta->titulo,
                    implode(', ', array_slice($etiquetasLimpias, 0, 20)),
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
     * Detección local (sin cuota de IA) del catálogo con alias frecuentes en ofertas reales.
     *
     * @param  Collection<int, Habilidad>  $catalogo
     * @param  array<int, string>  $etiquetas
     * @return array<int, array{obligatoria: bool}>
     */
    private function detectarHabilidadesLocales(Collection $catalogo, string $texto, array $etiquetas): array
    {
        $aliases = [
            'vue.js' => ['vue', 'vuejs', 'vue 3', 'vue3', 'vue js'],
            'node.js' => ['node', 'nodejs', 'node js'],
            'express.js' => ['express', 'expressjs'],
            'next.js' => ['nextjs', 'next js'],
            'nuxt' => ['nuxtjs', 'nuxt.js'],
            'nestjs' => ['nest.js'],
            'tailwind css' => ['tailwind', 'tailwindcss'],
            'postgresql' => ['postgres'],
            'mongodb' => ['mongo'],
            'sql server' => ['mssql'],
            'oracle database' => ['oracle db', 'oracle'],
            'kubernetes' => ['k8s'],
            'github actions' => ['gh actions'],
            'google cloud platform' => ['gcp'],
            'microsoft azure' => ['azure'],
            'aws' => ['amazon web services'],
            '.net core' => ['.net', 'dotnet', 'asp.net'],
            'html5' => ['html'],
            'css3' => ['css'],
            'api rest' => ['rest api', 'restful', 'api restful', 'apis rest'],
            'pruebas unitarias' => ['prueba unitaria', 'unit test', 'unit tests', 'unit testing'],
        ];

        $detectadas = [];

        foreach ($catalogo as $habilidad) {
            $nombre = mb_strtolower(trim($habilidad->nombre));
            if ($nombre === '') {
                continue;
            }

            if ($nombre === 'go') {
                if ($this->mencionaGo($texto, $etiquetas)) {
                    $detectadas[$habilidad->id_habilidad] = ['obligatoria' => true];
                }
                continue;
            }

            if ($this->textoCoincide($texto, $nombre)) {
                $detectadas[$habilidad->id_habilidad] = ['obligatoria' => true];
                continue;
            }

            foreach ($aliases[$nombre] ?? [] as $alias) {
                if ($this->textoCoincide($texto, $alias)) {
                    $detectadas[$habilidad->id_habilidad] = ['obligatoria' => true];
                    break;
                }
            }
        }

        return $detectadas;
    }

    private function textoCoincide(string $texto, string $termino): bool
    {
        $termino = trim($termino);
        if ($termino === '') {
            return false;
        }
        $pattern = '/(?<![a-z0-9])'.preg_quote($termino, '/').'(?![a-z0-9])/iu';

        return (bool) preg_match($pattern, $texto);
    }

    /** @param array<int, string> $etiquetas */
    private function mencionaGo(string $texto, array $etiquetas): bool
    {
        if (in_array('go', $etiquetas, true) || in_array('golang', $etiquetas, true)) {
            return true;
        }
        if ($this->textoCoincide($texto, 'golang')) {
            return true;
        }

        // Evita falsos positivos del verbo inglés «go»: exige contexto tecnológico cercano.
        return (bool) preg_match(
            '/\bgo\b[^.\n]{0,30}\b(developer|dev|engineer|programmer|backend|software|stack)\b|\b(developer|dev|engineer|programmer|backend|software)\b[^.\n]{0,30}\bgo\b/iu',
            $texto
        );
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
