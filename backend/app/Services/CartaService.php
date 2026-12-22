<?php

namespace App\Services;

use App\Adapters\Contracts\AIProviderInterface;
use App\Models\CartaPresentacion;
use App\Models\OfertaLaboral;
use App\Models\Usuario;
use App\Repositories\Contracts\AnalisisAfinidadRepositoryInterface;
use App\Repositories\Contracts\CartaPresentacionRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use App\Repositories\Contracts\ProyectoPortafolioRepositoryInterface;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CartaService
{
    private const LONGITUDES = [
        'corta' => ['min' => 120, 'max' => 160],
        'media' => ['min' => 200, 'max' => 250],
    ];

    private const TONOS = [
        'profesional' => 'formal y profesional, seguro y cordial',
        'cercano' => 'cercano y humano, cálido pero profesional',
        'directo' => 'directo y conciso, orientado a resultados',
    ];

    private const ENFASIS = [
        'equilibrado' => 'equilibra experiencia, habilidades técnicas y motivación',
        'tecnico' => 'prioriza las habilidades técnicas y el stack más relevante para la vacante',
        'proyectos' => 'prioriza proyectos del portafolio y lo que demuestran',
        'liderazgo' => 'destaca iniciativa, responsabilidad, comunicación y trabajo en equipo',
    ];

    private const ACCIONES_REFINAR = [
        'regenerar',
        'acortar',
        'ampliar',
        'mas_tecnica',
        'mas_cercana',
        'mas_directa',
    ];

    private const INSTRUCCIONES_REFINAR = [
        'regenerar' => 'Reescribe la carta desde cero mejorando claridad, estructura y concreción, manteniendo los datos verídicos y una extensión similar.',
        'acortar' => 'Acorta la carta para que sea más breve y directa, con un máximo de 130 palabras y sin perder el puesto, la empresa ni la firma.',
        'ampliar' => 'Amplía la carta con más detalle verídico del perfil, la experiencia o los proyectos (sin inventar nada), apuntando a 240-300 palabras.',
        'mas_tecnica' => 'Reescribe la carta para dar más protagonismo al stack técnico, las herramientas y los logros técnicos concretos, manteniendo una extensión similar.',
        'mas_cercana' => 'Reescribe la carta con un tono más cercano, humano y conversacional, manteniendo la profesionalidad y una extensión similar.',
        'mas_directa' => 'Reescribe la carta en un tono más directo y ejecutivo, eliminando relleno y frases genéricas, y acortándola entre un 15% y 25%.',
    ];

    public function __construct(
        private readonly AIProviderInterface $aiProvider,
        private readonly CartaPresentacionRepositoryInterface $cartaRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
        private readonly ProyectoPortafolioRepositoryInterface $proyectoRepository,
        private readonly AnalisisAfinidadRepositoryInterface $analisisRepository,
        private readonly RegistroErrorRepositoryInterface $errorRepository,
    ) {}

    /** @return Collection<int, CartaPresentacion> */
    public function listarPorUsuario(Usuario $usuario): Collection
    {
        return $this->cartaRepository->listarPorUsuario($usuario->id_usuario);
    }

    /**
     * Genera y persiste una carta (comportamiento del endpoint /cartas/generar).
     *
     * @param  array<string, mixed>  $opciones
     */
    public function generarConIA(Usuario $usuario, OfertaLaboral $oferta, string $tono = 'profesional', array $opciones = []): CartaPresentacion
    {
        $opciones['tono'] = $opciones['tono'] ?? $tono;

        $borrador = $this->generarBorrador($usuario, $oferta, $opciones);

        return $this->cartaRepository->crear([
            'id_usuario' => $usuario->id_usuario,
            'id_oferta' => $oferta->id_oferta,
            'titulo' => $borrador['titulo'],
            'contenido' => $borrador['contenido'],
            'generada_con_ia' => $borrador['generada_con_ia'],
            'parametros_ia' => $borrador['parametros_ia'],
        ]);
    }

    /**
     * Genera un borrador sin persistirlo para que el usuario lo revise antes de guardar.
     *
     * @param  array<string, mixed>  $opciones
     * @return array{titulo: string, contenido: string, generada_con_ia: bool, parametros_ia: array<string, mixed>, advertencia: ?string}
     */
    public function generarBorrador(Usuario $usuario, OfertaLaboral $oferta, array $opciones = []): array
    {
        $opciones = $this->normalizarOpciones($opciones);
        $this->validarProyectoDelUsuario($usuario, $opciones['id_proyecto']);

        $contexto = $this->construirContexto($usuario, $oferta, $opciones);
        $idioma = $this->resolverIdioma($opciones['idioma'], $oferta);
        $longitud = self::LONGITUDES[$opciones['longitud']];
        $prompt = $this->construirPromptGeneracion($contexto, $opciones, $idioma, $longitud);

        try {
            $contenido = $this->solicitarContenidoIA($prompt, $longitud['min'], $longitud['max']);
            $generada = true;
            $advertencia = null;
        } catch (Throwable $e) {
            $this->registrarErrorIA('Error al generar carta con Gemini (se usó plantilla base): '.$e->getMessage());
            $contenido = $this->plantillaRespaldo($contexto, $idioma, $opciones);
            $generada = false;
            $advertencia = 'Gemini no está disponible en este momento o la respuesta no fue válida; se generó una plantilla base editable.';
        }

        return [
            'titulo' => $this->tituloPara($oferta),
            'contenido' => $contenido,
            'generada_con_ia' => $generada,
            'parametros_ia' => $opciones,
            'advertencia' => $advertencia,
        ];
    }

    /**
     * Genera una propuesta de ajuste sobre una carta existente sin sobrescribirla.
     *
     * @return array{titulo: string, contenido: string, generada_con_ia: bool, parametros_ia: array<string, mixed>, advertencia: ?string}
     */
    public function refinarBorrador(Usuario $usuario, CartaPresentacion $carta, string $accion): array
    {
        if (! in_array($accion, self::ACCIONES_REFINAR, true)) {
            throw ValidationException::withMessages(['accion' => 'La acción de ajuste seleccionada no es válida.']);
        }

        $carta->loadMissing(['oferta.empresa', 'oferta.modalidad', 'oferta.habilidades']);
        $oferta = $carta->oferta;
        $parametros = $this->normalizarOpciones(is_array($carta->parametros_ia) ? $carta->parametros_ia : []);

        if ($accion === 'regenerar' && $oferta) {
            return $this->generarBorrador($usuario, $oferta, $parametros);
        }

        $contexto = $this->construirContexto($usuario, $oferta, $parametros);
        $idioma = $this->resolverIdioma($parametros['idioma'], $oferta);
        $instruccion = self::INSTRUCCIONES_REFINAR[$accion];
        $palabrasOriginales = $this->contarPalabras($carta->contenido);
        $prompt = $this->construirPromptRefinamiento($contexto, $idioma, $carta->contenido, $instruccion);

        $validadorExtra = function (string $texto) use ($accion, $palabrasOriginales): ?string {
            if (in_array($accion, ['acortar', 'mas_directa'], true)) {
                $palabras = $this->contarPalabras($texto);
                if ($palabras >= $palabrasOriginales) {
                    return "la carta debe tener menos de {$palabrasOriginales} palabras (tiene {$palabras})";
                }
            }

            return null;
        };

        try {
            $contenido = $this->solicitarContenidoIA($prompt, 60, 340, $validadorExtra);
            $generada = true;
            $advertencia = null;
        } catch (Throwable $e) {
            $this->registrarErrorIA('Error al refinar carta con Gemini: '.$e->getMessage());
            $contenido = $carta->contenido;
            $generada = false;
            $advertencia = 'No se pudo ajustar la carta con IA en este momento. Se mantuvo el contenido original.';
        }

        return [
            'titulo' => $carta->titulo ?: ($oferta ? $this->tituloPara($oferta) : 'Carta de presentación'),
            'contenido' => $contenido,
            'generada_con_ia' => $generada,
            'parametros_ia' => $parametros,
            'advertencia' => $advertencia,
        ];
    }

    /** @param array<string, mixed> $datos */
    public function crearManual(Usuario $usuario, array $datos): CartaPresentacion
    {
        $parametros = isset($datos['parametros_ia']) && is_array($datos['parametros_ia'])
            ? $this->normalizarOpciones($datos['parametros_ia'])
            : null;

        return $this->cartaRepository->crear([
            'id_usuario' => $usuario->id_usuario,
            'id_oferta' => $datos['id_oferta'] ?? null,
            'titulo' => $datos['titulo'],
            'contenido' => $datos['contenido'],
            'generada_con_ia' => (bool) ($datos['generada_con_ia'] ?? false),
            'parametros_ia' => $parametros,
        ]);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(CartaPresentacion $carta, array $datos): CartaPresentacion
    {
        $permitidos = array_intersect_key(
            $datos,
            array_flip(['id_oferta', 'titulo', 'contenido', 'generada_con_ia', 'parametros_ia'])
        );

        if (array_key_exists('parametros_ia', $permitidos)) {
            $permitidos['parametros_ia'] = is_array($permitidos['parametros_ia'])
                ? $this->normalizarOpciones($permitidos['parametros_ia'])
                : null;
        }

        return $this->cartaRepository->actualizar($carta, $permitidos);
    }

    public function eliminar(CartaPresentacion $carta): void
    {
        $this->cartaRepository->eliminar($carta);
    }

    /**
     * @param  array<string, mixed>  $opciones
     * @return array{tono: string, idioma: string, longitud: string, enfasis: string, id_proyecto: ?int}
     */
    private function normalizarOpciones(array $opciones): array
    {
        $tono = $opciones['tono'] ?? null;
        $idioma = $opciones['idioma'] ?? null;
        $longitud = $opciones['longitud'] ?? null;
        $enfasis = $opciones['enfasis'] ?? null;
        $idProyecto = $opciones['id_proyecto'] ?? null;

        return [
            'tono' => is_string($tono) && isset(self::TONOS[$tono]) ? $tono : 'profesional',
            'idioma' => is_string($idioma) && in_array($idioma, ['auto', 'es', 'en'], true) ? $idioma : 'auto',
            'longitud' => is_string($longitud) && isset(self::LONGITUDES[$longitud]) ? $longitud : 'media',
            'enfasis' => is_string($enfasis) && isset(self::ENFASIS[$enfasis]) ? $enfasis : 'equilibrado',
            'id_proyecto' => is_numeric($idProyecto) ? (int) $idProyecto : null,
        ];
    }

    private function validarProyectoDelUsuario(Usuario $usuario, ?int $idProyecto): void
    {
        if ($idProyecto === null) {
            return;
        }

        $proyecto = $this->proyectoRepository->buscarPorId($idProyecto);

        if (! $proyecto || (int) $proyecto->id_usuario !== (int) $usuario->id_usuario) {
            throw ValidationException::withMessages([
                'id_proyecto' => 'El proyecto seleccionado no existe o no pertenece a tu perfil.',
            ]);
        }
    }

    private function resolverIdioma(string $idioma, ?OfertaLaboral $oferta): string
    {
        if ($idioma === 'es' || $idioma === 'en') {
            return $idioma;
        }

        return $oferta && $oferta->idioma === 'en' ? 'en' : 'es';
    }

    private function tituloPara(OfertaLaboral $oferta): string
    {
        $empresa = $oferta->empresa?->nombre ?? 'la empresa';

        return "Carta para {$oferta->titulo} — {$empresa}";
    }

    /**
     * Reúne y selecciona la información del postulante y de la vacante para el prompt.
     *
     * @param  array<string, mixed>  $opciones
     * @return array<string, mixed>
     */
    private function construirContexto(Usuario $usuario, ?OfertaLaboral $oferta, array $opciones): array
    {
        if ($oferta) {
            $oferta->loadMissing(['empresa', 'modalidad', 'habilidades']);
        }

        $perfil = $this->perfilRepository->buscarPorUsuarioId($usuario->id_usuario);
        $proyectos = $this->proyectoRepository->listarPorUsuario($usuario->id_usuario);

        $skillsOferta = $oferta
            ? $oferta->habilidades->pluck('nombre')->filter()->values()->all()
            : [];
        $skillsOfertaNormalizadas = array_map(
            fn ($nombre) => mb_strtolower(trim((string) $nombre)),
            $skillsOferta
        );

        $habilidades = [];
        $skillsUsuarioNormalizadas = [];
        $coincidencias = [];
        $brechas = [];

        if ($perfil) {
            foreach ($perfil->habilidades as $habilidad) {
                $nombre = trim((string) $habilidad->nombre);
                if ($nombre === '') {
                    continue;
                }
                $skillsUsuarioNormalizadas[] = mb_strtolower($nombre);
                $nivel = is_string($habilidad->pivot?->nivel) ? $habilidad->pivot->nivel : 'sin nivel';
                $anios = $this->textoAnios($habilidad->pivot?->anios_experiencia);
                $habilidades[] = $nombre.' ('.$habilidad->tipo.', '.$nivel.($anios !== '' ? ', '.$anios : '').')';
            }
        }

        foreach ($skillsOferta as $indice => $nombre) {
            if (in_array($skillsOfertaNormalizadas[$indice] ?? '', $skillsUsuarioNormalizadas, true)) {
                $coincidencias[] = $nombre;
            } else {
                $brechas[] = $nombre;
            }
        }

        $porcentajeAfinidad = null;
        if ($perfil && $oferta) {
            $analisis = $this->analisisRepository->buscarPorPerfilYOferta(
                (int) $perfil->id_perfil,
                (int) $oferta->id_oferta
            );
            if ($analisis) {
                $porcentajeAfinidad = (int) round((float) $analisis->porcentaje);
            }
        }

        $seleccionadoId = $opciones['id_proyecto'] ?? null;
        $proyectosOrdenados = $proyectos->sortByDesc(function ($proyecto) use ($skillsOfertaNormalizadas, $seleccionadoId) {
            $skillsProyecto = $proyecto->habilidades
                ->pluck('nombre')
                ->map(fn ($nombre) => mb_strtolower(trim((string) $nombre)))
                ->all();
            $coinciden = count(array_intersect($skillsProyecto, $skillsOfertaNormalizadas));
            $bonus = $seleccionadoId !== null && (int) $proyecto->id_proyecto === (int) $seleccionadoId ? 1000 : 0;

            return $bonus + $coinciden;
        })->values();

        $limiteProyectos = ($opciones['enfasis'] ?? 'equilibrado') === 'proyectos' ? 3 : 2;
        $proyectosContexto = $proyectosOrdenados->take($limiteProyectos)->map(function ($proyecto) {
            $url = is_string($proyecto->url) && preg_match('#^https?://#i', trim($proyecto->url)) === 1
                ? trim($proyecto->url)
                : null;

            return [
                'nombre' => trim((string) $proyecto->nombre) ?: 'Proyecto',
                'descripcion' => $this->recortar((string) ($proyecto->descripcion ?? ''), 320),
                'tecnologias' => $proyecto->habilidades->pluck('nombre')->filter()->values()->all(),
                'url' => $url,
            ];
        })->all();

        $experiencias = $perfil ? $perfil->experiencias->take(3)->map(function ($experiencia) {
            $cargo = trim((string) ($experiencia->cargo ?? '')) ?: 'Rol';
            $empresa = trim((string) ($experiencia->empresa ?? '')) ?: 'Empresa';
            $desde = $experiencia->fecha_inicio?->format('Y');
            $hasta = $experiencia->fecha_fin?->format('Y') ?? ($desde ? 'actualidad' : null);
            $rango = trim(($desde ?? '').($hasta ? ($desde ? ' – ' : '').$hasta : ''));
            $descripcion = $this->recortar((string) ($experiencia->descripcion ?? ''), 300);

            return '- '.$cargo.' en '.$empresa.($rango !== '' ? ' ('.$rango.')' : '').($descripcion !== '' ? ': '.$descripcion : '');
        })->all() : [];

        $formaciones = $perfil ? $perfil->formaciones->take(2)->map(function ($formacion) {
            $titulo = trim((string) ($formacion->titulo ?? '')) ?: 'Formación';
            $institucion = trim((string) ($formacion->institucion ?? '')) ?: 'Institución';
            $desde = $formacion->fecha_inicio?->format('Y');
            $hasta = $formacion->fecha_fin?->format('Y');
            $rango = trim(($desde ?? '').($hasta ? ' – '.$hasta : ''));

            return '- '.$titulo.', '.$institucion.($rango !== '' ? ' ('.$rango.')' : '');
        })->all() : [];

        $enlaces = $perfil ? $perfil->enlaces->take(5)->map(
            fn ($enlace) => '- '.trim((string) ($enlace->tipo ?: 'Enlace')).': '.trim((string) $enlace->url)
        )->all() : [];

        return [
            'nombre' => trim($usuario->nombre.' '.$usuario->apellido) ?: $usuario->nombre_usuario,
            'titular' => $perfil?->titular,
            'resumen' => $this->recortar((string) ($perfil?->resumen ?? ''), 500),
            'ubicacion' => $perfil?->ubicacion,
            'email' => $usuario->email,
            'habilidades' => $habilidades,
            'skills_nombres' => array_values(array_filter(array_map(
                fn ($item) => trim((string) preg_replace('/\s*\(.*$/u', '', $item)),
                $habilidades
            ))),
            'coincidencias' => $coincidencias,
            'brechas' => $brechas,
            'porcentaje_afinidad' => $porcentajeAfinidad,
            'experiencias' => $experiencias,
            'formaciones' => $formaciones,
            'proyectos' => $proyectosContexto,
            'enlaces' => $enlaces,
            'oferta' => $oferta ? [
                'titulo' => (string) $oferta->titulo,
                'empresa' => $oferta->empresa?->nombre ?? 'la empresa',
                'modalidad' => $oferta->modalidad?->nombre ?? 'no especificada',
                'idioma' => (string) ($oferta->idioma ?? 'otro'),
                'descripcion' => $this->recortar((string) ($oferta->descripcion ?? ''), 1600),
                'skills' => $skillsOferta,
            ] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $contexto
     * @param  array<string, mixed>  $opciones
     * @param  array{min: int, max: int}  $longitud
     */
    private function construirPromptGeneracion(array $contexto, array $opciones, string $idioma, array $longitud): string
    {
        $idiomaNombre = $idioma === 'en' ? 'inglés profesional (English)' : 'español neutro latinoamericano';
        $tono = self::TONOS[$opciones['tono']] ?? self::TONOS['profesional'];
        $enfasis = self::ENFASIS[$opciones['enfasis']] ?? self::ENFASIS['equilibrado'];

        $reglas = "REGLAS OBLIGATORIAS:\n"
            ."- Escribe la carta completa en {$idiomaNombre}, aunque estas instrucciones estén en español (saludo, cuerpo y despedida en ese idioma).\n"
            ."- Extensión: entre {$longitud['min']} y {$longitud['max']} palabras en total.\n"
            ."- Tono: {$tono}.\n"
            ."- Enfoque: {$enfasis}.\n"
            .'- No inventes empresas, cargos, fechas, títulos, logros ni tecnologías que no aparezcan en los datos del postulante. '
            .'Si falta un dato, no lo menciones ni lo inventes; si es imprescindible, omítelo y redacta de forma general.\n'
            .'- No menciones como propias las tecnologías de la vacante que el postulante no tiene registradas.\n'
            .'- Destaca 2 o 3 habilidades que coincidan con la vacante y relaciónalas con proyectos o experiencia concretos.\n'
            .'- Menciona el puesto y el nombre de la empresa al menos una vez.\n'
            .'- Estructura: saludo dirigido al equipo de la empresa, 3 o 4 párrafos breves, cierre con llamada a la acción y firma con el nombre completo del postulante.\n'
            .'- No uses listas, viñetas, encabezados, Markdown, asunto ni fecha. No uses corchetes ni llaves como marcadores de posición.\n'
            .'- Evita clichés vacíos; escribe con concreción y naturalidad.\n'
            .'- Devuelve únicamente el texto de la carta, sin comentarios ni explicaciones.';

        return "Eres un redactor experto en cartas de presentación para el sector tecnológico. "
            ."Redacta una carta de presentación LISTA PARA ENVIAR usando solo información verídica del postulante.\n\n"
            .$reglas."\n\n"
            .$this->bloqueContexto($contexto);
    }

    /**
     * @param  array<string, mixed>  $contexto
     */
    private function construirPromptRefinamiento(array $contexto, string $idioma, string $contenidoActual, string $instruccion): string
    {
        $idiomaNombre = $idioma === 'en' ? 'inglés profesional (English)' : 'español neutro latinoamericano';

        return "Eres un editor experto de cartas de presentación del sector tecnológico.\n\n"
            ."TAREA: {$instruccion}\n\n"
            ."REGLAS OBLIGATORIAS:\n"
            ."- Conserva los datos verídicos (puesto, empresa, nombre del postulante). No inventes experiencia, títulos ni tecnologías.\n"
            ."- Mantén el idioma original de la carta ({$idiomaNombre}).\n"
            ."- Conserva una estructura de carta con saludo, párrafos y firma.\n"
            ."- No uses Markdown, listas, viñetas, asunto ni corchetes o llaves como marcadores.\n"
            ."- Devuelve únicamente la carta resultante, sin explicaciones.\n\n"
            ."CARTA ACTUAL:\n\"\"\"\n{$contenidoActual}\n\"\"\"\n\n"
            ."DATOS VERÍDICOS DEL POSTULANTE Y LA VACANTE (apóyate en ellos, no es obligatorio mencionar todo):\n"
            .$this->bloqueContexto($contexto);
    }

    /**
     * @param  array<string, mixed>  $contexto
     */
    private function bloqueContexto(array $contexto): string
    {
        $bloques = [];

        $bloques[] = "DATOS DEL POSTULANTE:\n"
            .'Nombre completo: '.$contexto['nombre']."\n"
            .'Titular: '.($contexto['titular'] ?: 'No registrado')."\n"
            .'Ubicación: '.($contexto['ubicacion'] ?: 'No registrada')."\n"
            .'Resumen profesional: '.($contexto['resumen'] ?: 'No registrado')."\n"
            .'Habilidades registradas: '.($contexto['habilidades'] ? implode('; ', $contexto['habilidades']) : 'Ninguna registrada')."\n"
            .'Habilidades que coinciden con la vacante: '.($contexto['coincidencias'] ? implode(', ', $contexto['coincidencias']) : 'Ninguna')."\n"
            .'Tecnologías de la vacante que el postulante NO tiene registradas (no presentarlas como propias): '
            .($contexto['brechas'] ? implode(', ', $contexto['brechas']) : 'Ninguna')."\n"
            ."Experiencias:\n".($contexto['experiencias'] ? implode("\n", $contexto['experiencias']) : '- Sin experiencia registrada')."\n"
            ."Formación:\n".($contexto['formaciones'] ? implode("\n", $contexto['formaciones']) : '- Sin formación registrada')."\n"
            ."Proyectos destacados:\n".($contexto['proyectos'] ? implode("\n", $this->formatearProyectos($contexto['proyectos'])) : '- Sin proyectos registrados')."\n"
            ."Enlaces profesionales:\n".($contexto['enlaces'] ? implode("\n", $contexto['enlaces']) : '- Sin enlaces registrados');

        if ($contexto['oferta'] !== null) {
            $oferta = $contexto['oferta'];
            $bloques[] = "DATOS DE LA VACANTE:\n"
                .'Puesto: '.$oferta['titulo']."\n"
                .'Empresa: '.$oferta['empresa']."\n"
                .'Modalidad: '.$oferta['modalidad']."\n"
                .'Idioma de la oferta: '.$oferta['idioma']."\n"
                .'Tecnologías requeridas: '.($oferta['skills'] ? implode(', ', $oferta['skills']) : 'No especificadas')."\n"
                .'Descripción de la vacante: '.($oferta['descripcion'] ?: 'No disponible');
        }

        return implode("\n\n", $bloques);
    }

    /**
     * @param  array<int, array{nombre: string, descripcion: string, tecnologias: array<int, string>, url: ?string}>  $proyectos
     * @return array<int, string>
     */
    private function formatearProyectos(array $proyectos): array
    {
        return array_map(function (array $proyecto): string {
            $linea = '- '.$proyecto['nombre'];
            if ($proyecto['descripcion'] !== '') {
                $linea .= ': '.$proyecto['descripcion'];
            }
            if ($proyecto['tecnologias'] !== []) {
                $linea .= ' (Tecnologías: '.implode(', ', $proyecto['tecnologias']).')';
            }
            if ($proyecto['url']) {
                $linea .= ' URL: '.$proyecto['url'];
            }

            return $linea;
        }, $proyectos);
    }

    /**
     * Solicita texto al proveedor de IA con validación y un reintento correctivo.
     */
    private function solicitarContenidoIA(
        string $prompt,
        int $minPalabras,
        int $maxPalabras,
        ?callable $validadorExtra = null
    ): string {
        $opciones = ['max_tokens' => 900, 'temperature' => 0.45];

        $contenido = $this->limpiarSalidaIA($this->aiProvider->generarTexto($prompt, $opciones));
        $problema = $this->validarCarta($contenido, $minPalabras, $maxPalabras, $validadorExtra);

        if ($problema !== null) {
            $promptCorreccion = $prompt."\n\nCORRECCIÓN OBLIGATORIA: la respuesta anterior no cumple las reglas porque {$problema}. "
                .'Vuelve a redactar la carta completa corrigiendo ese punto y respetando todas las instrucciones.';
            $contenido = $this->limpiarSalidaIA($this->aiProvider->generarTexto($promptCorreccion, $opciones));
            $problema = $this->validarCarta($contenido, $minPalabras, $maxPalabras, $validadorExtra);
        }

        if ($problema !== null) {
            throw new RuntimeException('La respuesta de Gemini no cumple las reglas: '.$problema.'.');
        }

        return $contenido;
    }

    private function limpiarSalidaIA(string $texto): string
    {
        $texto = trim($texto);
        $texto = preg_replace('/^```[a-zA-Z]*\s*|\s*```$/u', '', $texto) ?? $texto;
        $texto = preg_replace('/\*\*(.+?)\*\*/u', '$1', $texto) ?? $texto;
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = preg_replace('/[ \t]+/u', ' ', $texto) ?? $texto;
        $texto = preg_replace("/\n{3,}/u", "\n\n", $texto) ?? $texto;

        return trim($texto);
    }

    private function validarCarta(
        string $texto,
        int $minPalabras,
        int $maxPalabras,
        ?callable $validadorExtra = null
    ): ?string {
        if ($texto === '') {
            return 'la respuesta está vacía';
        }

        if (preg_match('/\[[^\]]{1,80}\]|\{\{?[^}]{1,80}\}?\}/u', $texto) === 1) {
            return 'el texto contiene marcadores entre corchetes o llaves';
        }

        $palabras = $this->contarPalabras($texto);
        $minTolerado = (int) max(1, floor($minPalabras * 0.8));
        $maxTolerado = (int) ceil($maxPalabras * 1.25);

        if ($palabras < $minTolerado || $palabras > $maxTolerado) {
            return "la extensión es de {$palabras} palabras y se esperaba entre {$minPalabras} y {$maxPalabras}";
        }

        if ($validadorExtra !== null) {
            $problema = $validadorExtra($texto);
            if (is_string($problema) && $problema !== '') {
                return $problema;
            }
        }

        return null;
    }

    private function contarPalabras(string $texto): int
    {
        return (int) preg_match_all('/[\p{L}\p{N}]+(?:[\'’\-][\p{L}\p{N}]+)*/u', $texto);
    }

    /**
     * @param  array<string, mixed>  $contexto
     * @param  array<string, mixed>  $opciones
     */
    private function plantillaRespaldo(array $contexto, string $idioma, array $opciones): string
    {
        $nombre = $contexto['nombre'] ?: 'Profesional';
        $empresa = $contexto['oferta']['empresa'] ?? ($idioma === 'en' ? 'your company' : 'su empresa');
        $puesto = $contexto['oferta']['titulo'] ?? ($idioma === 'en' ? 'the open position' : 'la vacante publicada');
        $stack = implode(', ', array_slice($contexto['coincidencias'] ?: $contexto['skills_nombres'], 0, 5));
        if ($stack === '') {
            $stack = $idioma === 'en' ? 'modern web technologies' : 'tecnologías web modernas';
        }
        $proyecto = $contexto['proyectos'][0]['nombre'] ?? null;

        if ($idioma === 'en') {
            $titular = $contexto['titular'] ?: 'software professional';
            $parrafo2 = $proyecto
                ? "In projects such as {$proyecto}, I have applied these skills to solve real-world problems and deliver maintainable results."
                : 'I enjoy building clear, maintainable solutions focused on results.';

            return "Dear {$empresa} team,\n\n"
                ."I am writing to express my interest in the {$puesto} position at {$empresa}. "
                ."As a {$titular}, I have hands-on experience with {$stack}.\n\n"
                .$parrafo2."\n\n"
                ."I would welcome the opportunity to contribute to your team and discuss how my profile can add value to your current initiatives.\n\n"
                ."Best regards,\n{$nombre}";
        }

        $titular = $contexto['titular'] ?: 'profesional de tecnología';
        $parrafo1 = match ($opciones['tono']) {
            'directo' => "Me postulo a la vacante de {$puesto} en {$empresa}. Como {$titular}, trabajo con {$stack} y busco aportar resultados concretos desde el primer día.",
            'cercano' => "Me encantaría sumarme a {$empresa} como {$puesto}. Soy {$titular} y disfruto trabajar con {$stack}, siempre con foco en resolver problemas reales.",
            default => "Me dirijo a ustedes con gran interés para postular a la vacante de {$puesto} en {$empresa}. Como {$titular}, cuento con experiencia trabajando con {$stack} y disfruto aportar soluciones claras, mantenibles y orientadas a resultados.",
        };
        $parrafo2 = $proyecto
            ? "En proyectos como {$proyecto} he aplicado estos conocimientos para resolver necesidades reales y entregar soluciones mantenibles."
            : 'Disfruto aportar soluciones claras, mantenibles y orientadas a resultados.';
        $modalidad = $contexto['oferta']['modalidad'] ?? '';
        $parrafo3 = 'Me entusiasma la oportunidad de sumar valor a sus proyectos actuales'
            .($modalidad !== '' && $modalidad !== 'no especificada' ? " bajo modalidad {$modalidad}" : '')
            .' y conversar sobre cómo mi perfil encaja con los objetivos del equipo.';

        return "Estimado equipo de {$empresa}:\n\n"
            .$parrafo1."\n\n"
            .$parrafo2."\n\n"
            .$parrafo3."\n\n"
            ."Quedo atento(a) a cualquier consulta.\n\nSaludos cordiales,\n{$nombre}";
    }

    private function textoAnios(mixed $anios): string
    {
        if (! is_numeric($anios)) {
            return '';
        }

        $valor = (float) $anios;
        if ($valor <= 0) {
            return '';
        }

        $formateado = rtrim(rtrim(number_format($valor, 1, '.', ''), '0'), '.');

        return $formateado.($valor === 1.0 ? ' año' : ' años');
    }

    private function recortar(string $texto, int $limite): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);
        if (mb_strlen($texto) <= $limite) {
            return $texto;
        }

        return rtrim(mb_substr($texto, 0, $limite - 1)).'…';
    }

    private function registrarErrorIA(string $mensaje): void
    {
        $this->errorRepository->registrar([
            'id_tarea' => null,
            'tipo' => 'ia',
            'mensaje' => $mensaje,
            'intento' => 1,
            'fecha' => now(),
            'resuelto' => false,
        ]);
    }
}
