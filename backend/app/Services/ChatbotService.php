<?php

namespace App\Services;

use App\Models\Habilidad;
use App\Models\OfertaLaboral;
use App\Models\Usuario;
use App\Repositories\Contracts\HabilidadRepositoryInterface;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use App\Repositories\Contracts\PostulacionRepositoryInterface;
use Illuminate\Support\Collection;

class ChatbotService
{
    public function __construct(
        private readonly PerfilRepositoryInterface $perfilRepository,
        private readonly HabilidadRepositoryInterface $habilidadRepository,
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
        private readonly PostulacionRepositoryInterface $postulacionRepository,
    ) {}

    /**
     * Procesa una consulta de búsqueda de empleo usando reglas deterministas locales (sin LLM).
     *
     * @return array{
     *     respuesta: string,
     *     intencion: string,
     *     ofertas: array<int, array<string, mixed>>,
     *     sugerencias: array<int, string>
     * }
     */
    public function responder(Usuario $usuario, string $mensaje): array
    {
        $textoNormalizado = $this->normalizarTexto($mensaje);
        $perfil = $this->perfilRepository->obtenerPorUsuarioConDetalles($usuario->id_usuario);
        $skillsUsuario = $perfil->habilidades;
        $catalogo = $this->habilidadRepository->buscarCatalogo();
        $ofertasVigentes = OfertaLaboral::query()
            ->with(['empresa', 'modalidad', 'habilidades'])
            ->where('vigente', true)
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id_oferta')
            ->get();

        // 1. Detección de intención por saludos o ayuda
        if ($this->contieneAlguno($textoNormalizado, ['hola', 'buenas', 'buenos dias', 'buenas tardes', 'ayuda', 'que puedes hacer', 'comandos'])) {
            $cantidadSkills = $skillsUsuario->count();
            $introSkills = $cantidadSkills > 0
                ? "Tienes {$cantidadSkills} habilidades registradas en tu perfil."
                : 'Aún no registras habilidades en tu perfil; agrégalas en Mi Perfil para recomendaciones más precisas.';

            return [
                'respuesta' => "Hola, {$usuario->nombre}. Soy el asistente tradicional de búsqueda de empleo (sin IA externa). {$introSkills} Puedo recomendarte vacantes según tus skills, filtrar por tecnología o modalidad, ver los mejores salarios o revisar tus postulaciones.",
                'intencion' => 'saludo_ayuda',
                'ofertas' => [],
                'sugerencias' => [
                    'Empleos para mis habilidades',
                    'Ofertas remotas',
                    '¿Qué tecnologías aprender?',
                    'Mejor pagados',
                ],
            ];
        }

        // 2. Estado de postulaciones personales
        if ($this->contieneAlguno($textoNormalizado, ['postulacion', 'postulaciones', 'kanban', 'seguimiento', 'mis aplicaciones'])) {
            $conteos = $this->postulacionRepository->contarPorEstadoUsuario($usuario->id_usuario);
            $total = array_sum($conteos);

            if ($total === 0) {
                return [
                    'respuesta' => 'Todavía no tienes postulaciones registradas en tu tablero Kanban. Puedes explorar las vacantes recomendadas y postularte en un clic desde Ofertas.',
                    'intencion' => 'postulaciones',
                    'ofertas' => [],
                    'sugerencias' => ['Empleos para mis habilidades', 'Ofertas remotas'],
                ];
            }

            $resumen = sprintf(
                'Tienes %d postulaciones registradas: %d en Postulado, %d en En revisión, %d en Entrevista, %d en Oferta y %d en Cerrado.',
                $total,
                $conteos['postulado'] ?? 0,
                $conteos['en_revision'] ?? 0,
                $conteos['entrevista'] ?? 0,
                $conteos['oferta'] ?? 0,
                $conteos['cerrado'] ?? 0,
            );

            return [
                'respuesta' => $resumen,
                'intencion' => 'postulaciones',
                'ofertas' => [],
                'sugerencias' => ['Empleos para mis habilidades', '¿Qué tecnologías aprender?'],
            ];
        }

        // 3. Brechas y tecnologías más demandadas del mercado
        if ($this->contieneAlguno($textoNormalizado, ['aprender', 'brecha', 'brechas', 'falta', 'faltan', 'demanda', 'demandadas', 'tendencia', 'recomiendame estudiar'])) {
            $topMercado = $this->ofertaRepository->topTecnologiasDemandadas(8);
            $misIds = $skillsUsuario->pluck('id_habilidad')->all();

            $faltantesTop = $topMercado
                ->filter(fn ($row) => ! in_array((int) $row->id_habilidad, $misIds, true))
                ->take(4)
                ->values();

            if ($topMercado->isEmpty()) {
                return [
                    'respuesta' => 'Aún no hay suficientes ofertas vigentes con tecnologías etiquetadas para calcular tendencias.',
                    'intencion' => 'brechas_mercado',
                    'ofertas' => [],
                    'sugerencias' => ['Empleos para mis habilidades', 'Ofertas remotas'],
                ];
            }

            if ($faltantesTop->isEmpty()) {
                $nombresTop = $topMercado->take(4)->pluck('nombre')->implode(', ');

                return [
                    'respuesta' => "¡Excelente cobertura! Ya dominas las tecnologías más demandadas del mercado actual ({$nombresTop}).",
                    'intencion' => 'brechas_mercado',
                    'ofertas' => $this->puntuarOfertas($ofertasVigentes, $skillsUsuario)->take(3)->values()->all(),
                    'sugerencias' => ['Empleos para mis habilidades', 'Mejor pagados'],
                ];
            }

            $listaFaltantes = $faltantesTop
                ->map(fn ($row) => "{$row->nombre} ({$row->total_ofertas} ofertas)")
                ->implode(', ');

            return [
                'respuesta' => "Según las ofertas vigentes, las tecnologías más solicitadas que aún no tienes en tu perfil son: {$listaFaltantes}. Reforzar alguna aumentará tu afinidad en más vacantes.",
                'intencion' => 'brechas_mercado',
                'ofertas' => [],
                'sugerencias' => ['Empleos para mis habilidades', 'Ofertas remotas', 'Mis postulaciones'],
            ];
        }

        // 4. Salarios más altos
        if ($this->contieneAlguno($textoNormalizado, ['salario', 'sueldo', 'pagado', 'pagadas', 'paga', 'remuneracion', 'mejor pago', 'ganar'])) {
            $conSalario = $ofertasVigentes
                ->filter(fn (OfertaLaboral $o) => $o->salario_max !== null || $o->salario_min !== null)
                ->sortByDesc(fn (OfertaLaboral $o) => (float) ($o->salario_max ?? $o->salario_min ?? 0));

            $recomendadas = $this->puntuarOfertas($conSalario, $skillsUsuario, false)->take(4)->values()->all();

            return [
                'respuesta' => $recomendadas !== []
                    ? 'Estas son las vacantes vigentes con mayor remuneración publicada (ordenadas de mayor a menor salario):'
                    : 'Por ahora ninguna oferta vigente tiene un rango salarial publicado.',
                'intencion' => 'salarios',
                'ofertas' => $recomendadas,
                'sugerencias' => ['Empleos para mis habilidades', 'Ofertas remotas'],
            ];
        }

        // 5. Detección de tecnologías específicas mencionadas en la consulta
        $skillsMencionadas = $this->detectarHabilidadesEnTexto($textoNormalizado, $catalogo);
        if ($skillsMencionadas->isNotEmpty()) {
            $idsBuscados = $skillsMencionadas->pluck('id_habilidad')->all();
            $nombresBuscados = $skillsMencionadas->pluck('nombre')->implode(', ');

            $filtradas = $ofertasVigentes->filter(function (OfertaLaboral $oferta) use ($idsBuscados, $skillsMencionadas): bool {
                $idsOferta = $oferta->habilidades->pluck('id_habilidad')->all();
                if (array_intersect($idsBuscados, $idsOferta) !== []) {
                    return true;
                }
                $textoOferta = $this->normalizarTexto($oferta->titulo.' '.$oferta->descripcion);
                foreach ($skillsMencionadas as $skill) {
                    if (str_contains($textoOferta, $this->normalizarTexto($skill->nombre))) {
                        return true;
                    }
                }

                return false;
            });

            $resultados = $this->puntuarOfertas($filtradas, $skillsUsuario)->take(4)->values()->all();

            return [
                'respuesta' => $resultados !== []
                    ? "Encontré estas ofertas relacionadas con {$nombresBuscados}, ordenadas según afinidad con tu perfil:"
                    : "No encontré vacantes vigentes que pidan {$nombresBuscados} en este momento.",
                'intencion' => 'busqueda_tecnologia',
                'ofertas' => $resultados,
                'sugerencias' => ['Empleos para mis habilidades', 'Ofertas remotas', '¿Qué tecnologías aprender?'],
            ];
        }

        // 6. Filtro por modalidad (remoto, híbrido, local, freelance)
        $modalidadDetectada = $this->detectarModalidad($textoNormalizado);
        if ($modalidadDetectada !== null) {
            $filtradas = $ofertasVigentes->filter(
                fn (OfertaLaboral $o) => $o->modalidad?->nombre === $modalidadDetectada
            );
            $resultados = $this->puntuarOfertas($filtradas, $skillsUsuario)->take(4)->values()->all();

            return [
                'respuesta' => $resultados !== []
                    ? "Estas son las vacantes vigentes en modalidad {$modalidadDetectada}:"
                    : "No hay vacantes vigentes en modalidad {$modalidadDetectada} por el momento.",
                'intencion' => 'filtro_modalidad',
                'ofertas' => $resultados,
                'sugerencias' => ['Empleos para mis habilidades', 'Mejor pagados', '¿Qué tecnologías aprender?'],
            ];
        }

        // 7. Recomendación principal por habilidades del perfil
        if ($this->contieneAlguno($textoNormalizado, ['habilidad', 'habilidades', 'skill', 'skills', 'recomiend', 'afinidad', 'encaja', 'perfil', 'empleo', 'empleos', 'trabajo', 'trabajos', 'vacante', 'vacantes', 'oferta', 'ofertas', 'buscar'])) {
            if ($skillsUsuario->isEmpty()) {
                $recientes = $this->puntuarOfertas($ofertasVigentes, $skillsUsuario, false)->take(3)->values()->all();

                return [
                    'respuesta' => 'Aún no tienes habilidades registradas en Mi Perfil para calcular coincidencias exactas. Te muestro las vacantes más recientes; agrega tus tecnologías para ordenarlas por afinidad:',
                    'intencion' => 'recomendacion_sin_skills',
                    'ofertas' => $recientes,
                    'sugerencias' => ['Ofertas remotas', '¿Qué tecnologías aprender?', 'Mejor pagados'],
                ];
            }

            $puntuadas = $this->puntuarOfertas($ofertasVigentes, $skillsUsuario);
            $conCoincidencia = $puntuadas->filter(fn (array $item) => $item['afinidad'] > 0)->take(4)->values();

            if ($conCoincidencia->isEmpty()) {
                return [
                    'respuesta' => 'Ninguna de las ofertas vigentes coincide todavía con tus habilidades actuales. Revisa las tecnologías más demandadas para ampliar tu perfil:',
                    'intencion' => 'recomendacion_sin_match',
                    'ofertas' => $puntuadas->take(3)->values()->all(),
                    'sugerencias' => ['¿Qué tecnologías aprender?', 'Ofertas remotas'],
                ];
            }

            return [
                'respuesta' => 'Según las habilidades de tu perfil, estas son las ofertas con mayor compatibilidad:',
                'intencion' => 'recomendacion_habilidades',
                'ofertas' => $conCoincidencia->all(),
                'sugerencias' => ['¿Qué tecnologías aprender?', 'Ofertas remotas', 'Mejor pagados'],
            ];
        }

        // 8. Búsqueda libre por palabras clave en título/descripción/empresa
        $palabras = array_values(array_filter(
            explode(' ', $textoNormalizado),
            fn (string $p) => mb_strlen($p) >= 3
        ));

        if ($palabras !== []) {
            $coincidentesTexto = $ofertasVigentes->filter(function (OfertaLaboral $o) use ($palabras): bool {
                $cuerpo = $this->normalizarTexto($o->titulo.' '.$o->descripcion.' '.($o->empresa?->nombre ?? ''));
                foreach ($palabras as $palabra) {
                    if (str_contains($cuerpo, $palabra)) {
                        return true;
                    }
                }

                return false;
            });

            if ($coincidentesTexto->isNotEmpty()) {
                return [
                    'respuesta' => 'Encontré estas ofertas relacionadas con tu búsqueda:',
                    'intencion' => 'busqueda_libre',
                    'ofertas' => $this->puntuarOfertas($coincidentesTexto, $skillsUsuario)->take(4)->values()->all(),
                    'sugerencias' => ['Empleos para mis habilidades', 'Ofertas remotas', 'Ayuda'],
                ];
            }
        }

        return [
            'respuesta' => 'No entendí del todo tu consulta, pero puedo recomendarte vacantes según tus habilidades, buscar por tecnología (ej. "Laravel", "Python", "Docker") o filtrar por modalidad ("remoto", "híbrido", "freelance").',
            'intencion' => 'desconocida',
            'ofertas' => [],
            'sugerencias' => [
                'Empleos para mis habilidades',
                'Ofertas con Laravel',
                'Ofertas remotas',
                '¿Qué tecnologías aprender?',
            ],
        ];
    }

    /**
     * @param  Collection<int, OfertaLaboral>  $ofertas
     * @param  Collection<int, Habilidad>  $skillsUsuario
     * @return Collection<int, array<string, mixed>>
     */
    private function puntuarOfertas(Collection $ofertas, Collection $skillsUsuario, bool $ordenarPorAfinidad = true): Collection
    {
        $idsUsuario = $skillsUsuario->pluck('id_habilidad')->all();

        $mapeadas = $ofertas->map(function (OfertaLaboral $oferta) use ($idsUsuario): array {
            $coincidentes = [];
            $faltantes = [];

            foreach ($oferta->habilidades as $skill) {
                if (in_array($skill->id_habilidad, $idsUsuario, true)) {
                    $coincidentes[] = $skill->nombre;
                } else {
                    $faltantes[] = $skill->nombre;
                }
            }

            $total = count($coincidentes) + count($faltantes);
            $afinidad = $total > 0 ? (int) round((count($coincidentes) / $total) * 100) : 0;

            $salario = null;
            if ($oferta->salario_min !== null || $oferta->salario_max !== null) {
                $moneda = $oferta->moneda ?: 'USD';
                $min = $oferta->salario_min !== null ? number_format((float) $oferta->salario_min, 0) : null;
                $max = $oferta->salario_max !== null ? number_format((float) $oferta->salario_max, 0) : null;
                $salario = $min && $max && $min !== $max
                    ? "{$moneda} {$min} - {$max}"
                    : "{$moneda} ".($min ?? $max);
            }

            return [
                'id_oferta' => $oferta->id_oferta,
                'titulo' => $oferta->titulo,
                'empresa' => $oferta->empresa?->nombre ?? '',
                'modalidad' => $oferta->modalidad?->nombre ?? 'remoto',
                'salario' => $salario,
                'afinidad' => $afinidad,
                'coincidentes' => $coincidentes,
                'faltantes' => $faltantes,
            ];
        });

        if (! $ordenarPorAfinidad) {
            return $mapeadas;
        }

        return $mapeadas->sort(function (array $a, array $b): int {
            $cmpAfinidad = $b['afinidad'] <=> $a['afinidad'];
            if ($cmpAfinidad !== 0) {
                return $cmpAfinidad;
            }

            return count($b['coincidentes']) <=> count($a['coincidentes']);
        });
    }

    /**
     * @param  Collection<int, Habilidad>  $catalogo
     * @return Collection<int, Habilidad>
     */
    private function detectarHabilidadesEnTexto(string $textoNormalizado, Collection $catalogo): Collection
    {
        $aliases = [
            'vue' => 'vue.js',
            'vuejs' => 'vue.js',
            'node' => 'node.js',
            'nodejs' => 'node.js',
            'express' => 'express.js',
            'tailwind' => 'tailwind css',
            'postgres' => 'postgresql',
            'gcp' => 'google cloud platform',
            'azure' => 'microsoft azure',
            'dotnet' => '.net core',
        ];

        $tokens = preg_split('/[\s,;:.!?\/]+/', $textoNormalizado) ?: [];
        $tokensExpandidos = $tokens;
        foreach ($tokens as $tok) {
            if (isset($aliases[$tok])) {
                $tokensExpandidos[] = $aliases[$tok];
            }
        }
        $textoExpandido = $textoNormalizado.' '.implode(' ', $tokensExpandidos);

        return $catalogo->filter(function (Habilidad $skill) use ($textoExpandido): bool {
            $nombre = $this->normalizarTexto($skill->nombre);
            $pattern = '/(?<![a-z0-9])'.preg_quote($nombre, '/').'(?![a-z0-9])/i';

            return (bool) preg_match($pattern, $textoExpandido);
        })->values();
    }

    private function detectarModalidad(string $textoNormalizado): ?string
    {
        if (str_contains($textoNormalizado, 'remoto') || str_contains($textoNormalizado, 'remota')) {
            return 'remoto';
        }
        if (str_contains($textoNormalizado, 'hibrid')) {
            return 'hibrido';
        }
        if (str_contains($textoNormalizado, 'local') || str_contains($textoNormalizado, 'presencial')) {
            return 'local';
        }
        if (str_contains($textoNormalizado, 'freelance')) {
            return 'freelance';
        }

        return null;
    }

    /** @param array<int, string> $palabras */
    private function contieneAlguno(string $texto, array $palabras): bool
    {
        foreach ($palabras as $palabra) {
            if (str_contains($texto, $palabra)) {
                return true;
            }
        }

        return false;
    }

    private function normalizarTexto(string $texto): string
    {
        $lower = mb_strtolower(trim($texto));

        return strtr($lower, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
            'ñ' => 'n',
        ]);
    }
}
