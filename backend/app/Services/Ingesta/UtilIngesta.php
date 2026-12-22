<?php

namespace App\Services\Ingesta;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Utilidades compartidas por los conectores de ingesta: limpieza de HTML,
 * canonicalización de URLs, clasificación de modalidad, salario y fechas.
 */
final class UtilIngesta
{
    private const TITULO_TECH = '/\b(developer|developers|desarrollador(?:a|es)?|programador(?:a|es)?|programmer|software|backend|back-end|frontend|front-end|full ?stack|devops|\bsre\b|site reliability|\bsdet\b|data scientist|data engineer|data analyst|analista de datos|machine learning|\bml\b|\bai\b|genai|generative ai|\bllm\b|inteligencia artificial|applied scientist|prompt engineer|security|ciberseguridad|seguridad inform[aá]tica|\bqa\b|quality assurance|tester|testing|pruebas|calidad de software|architect|arquitecto|sysadmin|system administrator|cloud|nube|\bios\b|android|mobile|m[oó]vil|web|php|laravel|symfony|python|javascript|typescript|react|vue|angular|node(?:\.js)?|golang|\bgo\b|rust|java|kotlin|swift|\bsql\b|database|base de datos|it support|soporte|tech lead|\bcto\b|inform[aá]tic|sistemas|tecnolog[ií]a|computaci[oó]n|redes|platform engineer|solutions? architect|engineering manager|engineer(?:ing)?|technical|ingenier[ií]a)/iu';

    private const EXCLUIR_TECH = '/\b(venta|ventas|comercial|vendedor(?:a)?|account (?:manager|executive)|accounts? (?:manager|executive|specialist)|key account|sales|recruit(?:er|ing|ment)?|reclutamiento|marketing|talent(?:o)?|nurse|enfermer(?:a|o)|therap|terapeut|accountant|accounting|contador(?:a)?|contabilidad|tax|impuesto|legal|abogad[oa]|counsel|warehouse|almac[eé]n|warehouseman|driver|conductor|chofer|teacher|profesor(?:a)?|docente|kundenservice|customer service|atenci[oó]n al cliente|supplier quality|calidad de proveedor|mec[aá]nic|electr(?:ic|o|ista)|manufactur|production|producci[oó]n|pflege|data entry|recepcionista|secretari|asistente administrativ|asesor comercial|auxiliar de almac[eé]n|[oó]ptico|optic|vertrieb|verk[aä]ufer|eink[aä]ufer|einkauf|controlling|personalreferent|referent|bauleiter|monteur|fahrer|lager|arzt|physio|sachbearbeiter|assistenz|verkauf|product design|dise[nñ]o de producto|designer|dise[nñ]ador(?:a)?|communications?|comunicaci[oó]n(?:es)?|compliance|cumplimiento|affiliate|afiliad[oa]?|specialist editor|editor(?:a)?|rater|translation|translator|traductor(?:a)?|moderator|moderador(?:a)?|firearms|ammunition|weapons)/iu';

    /** @var array<int, string> */
    private const ETIQUETAS_TECH = [
        'php', 'laravel', 'symfony', 'javascript', 'typescript', 'react', 'react native',
        'vue', 'vue.js', 'angular', 'next.js', 'node.js', 'node', 'python', 'django',
        'flask', 'fastapi', 'java', 'spring', 'kotlin', 'swift', 'golang', 'go', 'rust',
        'ruby', 'rails', '.net', 'c#', 'sql', 'postgresql', 'mysql', 'mongodb', 'redis',
        'docker', 'kubernetes', 'aws', 'gcp', 'azure', 'devops', 'sre', 'linux', 'git',
        'api', 'graphql', 'machine learning', 'ml', 'ai', 'llm', 'data science',
        'data engineer', 'cybersecurity', 'security', 'qa', 'testing', 'frontend',
        'backend', 'full stack', 'ios', 'android', 'flutter',
    ];

    /**
     * Repara texto con UTF-8 mal interpretado como Latin-1 (p. ej. «worldâ€™s» → «world’s»)
     * sin alterar acentos legítimos ya codificados en UTF-8.
     */
    public static function corregirMojibake(string $texto): string
    {
        if ($texto === '' || ! preg_match('/[\x{0080}-\x{00FF}]/u', $texto)) {
            return $texto;
        }

        $corregido = preg_replace_callback('/[\x{0080}-\x{00FF}]{2,}/u', function (array $m): string {
            $bytes = '';
            foreach (preg_split('//u', $m[0], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
                $codePoint = mb_ord($char, 'UTF-8');
                if ($codePoint === false || $codePoint > 0xFF) {
                    return $m[0];
                }
                $bytes .= chr($codePoint);
            }

            return ($bytes !== '' && mb_check_encoding($bytes, 'UTF-8')) ? $bytes : $m[0];
        }, $texto) ?? $texto;

        return preg_replace('/Â(?=\s|$)/u', '', $corregido) ?? $corregido;
    }

    public static function limpiarLinea(?string $valor, int $limite = 150): string
    {
        $texto = html_entity_decode((string) $valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = strip_tags($texto);
        $texto = self::corregirMojibake($texto);
        $texto = str_replace("\xc2\xa0", ' ', $texto);
        $texto = preg_replace('/\s+/u', ' ', $texto) ?? $texto;

        return mb_substr(trim($texto), 0, $limite);
    }

    public static function textoDesdeHtml(?string $html, int $limite = 3500): string
    {
        $texto = html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace('#<(script|style|noscript)[^>]*>.*?</\1>#is', ' ', $texto) ?? $texto;
        $texto = preg_replace('#<br\s*/?>#i', "\n", $texto) ?? $texto;
        $texto = preg_replace('#</(p|div|li|h[1-6]|tr|section|article|ul|ol)>#i', "\n", $texto) ?? $texto;
        $texto = preg_replace('#<li[^>]*>#i', '• ', $texto) ?? $texto;
        $texto = strip_tags($texto);
        $texto = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = self::corregirMojibake($texto);
        $texto = str_replace(["\xc2\xa0", "\r"], [' ', ''], $texto);
        $texto = preg_replace('/[ \t]+/u', ' ', $texto) ?? $texto;
        $texto = preg_replace('/\n[ \t]+/u', "\n", $texto) ?? $texto;
        $texto = preg_replace("/\n{3,}/", "\n\n", $texto) ?? $texto;

        return mb_substr(trim($texto), 0, $limite);
    }

    public static function normalizarUrl(?string $url, ?string $base = null): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        } elseif (str_starts_with($url, '/') && $base) {
            $partesBase = parse_url($base);
            if (is_array($partesBase) && isset($partesBase['scheme'], $partesBase['host'])) {
                $puerto = isset($partesBase['port']) ? ':'.$partesBase['port'] : '';
                $url = $partesBase['scheme'].'://'.$partesBase['host'].$puerto.$url;
            }
        } elseif (! preg_match('#^https?://#i', $url) && $base) {
            $url = rtrim($base, '/').'/'.ltrim($url, '/');
        }

        $partes = parse_url($url);
        if (! is_array($partes) || empty($partes['scheme']) || empty($partes['host'])) {
            return null;
        }

        $scheme = strtolower($partes['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($partes['host']);
        $puerto = isset($partes['port']) ? ':'.$partes['port'] : '';
        $path = $partes['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        } elseif ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $query = [];
        if (! empty($partes['query'])) {
            parse_str($partes['query'], $parametros);
            foreach ($parametros as $clave => $valor) {
                $claveLower = strtolower((string) $clave);
                if (
                    str_starts_with($claveLower, 'utm_') ||
                    in_array($claveLower, [
                        'ref', 'source', 'fbclid', 'gclid', 'mc_cid', 'mc_eid',
                        'trk', 'trackingid', 'gh_src', 'lever-source',
                    ], true)
                ) {
                    continue;
                }
                $query[$clave] = $valor;
            }
        }

        $resultado = $scheme.'://'.$host.$puerto.$path;
        if ($query !== []) {
            $resultado .= '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return mb_strlen($resultado) <= 500 ? $resultado : null;
    }

    /**
     * Detecta el idioma principal de una vacante (español, inglés u otro).
     * Usa palabras funcionales y señales ortográficas para evitar depender de IA.
     */
    public static function detectarIdioma(?string $titulo, ?string $descripcion): string
    {
        $texto = mb_strtolower(trim((string) $titulo)."\n".trim((string) $descripcion));
        if ($texto === '') {
            return 'otro';
        }

        static $conjuntos = null;
        if ($conjuntos === null) {
            $listas = [
                'es' => [
                    'el', 'la', 'los', 'las', 'un', 'una', 'unos', 'unas', 'de', 'del', 'al', 'en', 'y', 'o',
                    'que', 'con', 'por', 'para', 'sin', 'sobre', 'entre', 'hasta', 'desde', 'como', 'más', 'pero',
                    'si', 'no', 'se', 'su', 'sus', 'es', 'son', 'ser', 'estar', 'hay', 'muy', 'también', 'cuando',
                    'donde', 'este', 'esta', 'estos', 'estas', 'nuestro', 'nuestra', 'nuestros', 'nuestras',
                    'trabajo', 'equipo', 'empresa', 'experiencia', 'desarrollo', 'desarrollador', 'desarrolladora',
                    'buscamos', 'requisitos', 'funciones', 'responsabilidades', 'conocimientos', 'conocimiento',
                    'proyecto', 'proyectos', 'cliente', 'clientes', 'cargo', 'puesto', 'años', 'gestión',
                    'formación', 'nivel', 'inglés', 'español', 'ofrecemos', 'beneficios', 'sistema', 'sistemas',
                    'aplicaciones', 'puedas', 'debes', 'tendrás', 'será', 'estamos', 'búsqueda', 'incorporar',
                    'perfil', 'valoramos', 'ofrecer', 'realizar', 'desarrollar', 'mantener', 'apoyar', 'coordinar',
                    'gestionar', 'conocer', 'tu', 'tus', 'te', 'contigo', 'laboral', 'funcional', 'técnico',
                    'técnica', 'tecnología', 'información', 'análisis', 'pruebas', 'calidad',
                ],
                'en' => [
                    'the', 'and', 'of', 'to', 'in', 'for', 'with', 'on', 'is', 'are', 'was', 'were', 'be', 'been',
                    'being', 'you', 'your', 'we', 'our', 'us', 'they', 'their', 'this', 'that', 'these', 'those',
                    'it', 'its', 'as', 'by', 'from', 'at', 'an', 'or', 'not', 'have', 'has', 'had', 'will',
                    'would', 'can', 'could', 'should', 'who', 'what', 'which', 'when', 'where', 'how', 'about',
                    'into', 'across', 'over', 'more', 'most', 'all', 'any', 'other', 'role', 'team', 'work',
                    'working', 'experience', 'skills', 'requirements', 'responsibilities', 'company', 'job',
                    'looking', 'join', 'help', 'build', 'building', 'develop', 'developer', 'developers',
                    'engineer', 'engineers', 'engineering', 'product', 'customers', 'customer', 'opportunity',
                    'benefits', 'strong', 'ability', 'years', 'including', 'well', 'also', 'may', 'must', 'ensure',
                    'support', 'within', 'through', 'while', 'youll', 'but', 'them', 'there', 'then', 'than',
                    'some', 'such', 'only', 'under', 'between', 'during', 'before', 'after', 'why', 'each', 'both',
                    'few', 'others', 'own', 'same', 'so', 'too', 'very', 'just', 'now', 'use', 'used', 'using',
                    'builds', 'design', 'designing', 'manage', 'managing', 'supporting', 'reliable', 'scalable',
                    'systems', 'software', 'data', 'services', 'service', 'tools', 'tool', 'world', 'companies',
                    'people', 'products', 'platform', 'platforms', 'solutions', 'solution', 'development',
                    'applications', 'application', 'security', 'cloud', 'api', 'apis', 'code', 'codebase',
                    'technical', 'technology', 'technologies', 'business', 'users', 'user',
                ],
                'de' => [
                    'der', 'die', 'das', 'den', 'dem', 'des', 'und', 'oder', 'mit', 'für', 'von', 'im', 'zu', 'zum',
                    'zur', 'als', 'ist', 'sind', 'wir', 'uns', 'unsere', 'unseren', 'unser', 'deine', 'dein',
                    'deinen', 'du', 'dich', 'dir', 'bei', 'ein', 'eine', 'einen', 'einem', 'einer', 'nicht', 'auf',
                    'aus', 'sich', 'werden', 'wird', 'haben', 'hat', 'auch', 'wenn', 'sie', 'ihre', 'ihr', 'über',
                    'durch', 'nach', 'vor', 'kann', 'können', 'müssen', 'sowie', 'weitere', 'gute', 'sehr',
                    'stelle', 'stellen', 'aufgaben', 'anforderungen', 'kenntnisse', 'erfahrung', 'entwicklung',
                    'unternehmen', 'team', 'projekt', 'projekte', 'arbeiten', 'gestalten', 'unterstützen',
                    'deutsch', 'german', 'deiner', 'deinem', 'deines', 'wirst', 'bist', 'dann', 'dass', 'noch',
                    'nur', 'schon', 'immer', 'mehr', 'alle', 'ihren', 'ihrem', 'ihrer', 'unserer', 'dieser',
                    'diese', 'dieses', 'diesem', 'diesen', 'jede', 'jeden', 'jeder', 'gerne', 'bereit', 'spaß',
                    'spass', 'möchtest', 'möchten', 'entwickeln', 'verantwortung', 'erfahrungen', 'berufserfahrung',
                    'ausbildung', 'studium', 'fähigkeiten', 'aufgabenbereich',
                ],
                'fr' => [
                    'le', 'la', 'les', 'des', 'du', 'de', 'et', 'en', 'un', 'une', 'pour', 'avec', 'dans', 'sur',
                    'par', 'au', 'aux', 'est', 'sont', 'nous', 'vous', 'votre', 'notre', 'nos', 'vos', 'qui', 'que',
                    'quoi', 'dont', 'où', 'ce', 'cet', 'cette', 'ces', 'se', 'sa', 'son', 'ses', 'leur', 'leurs',
                    'plus', 'mais', 'ou', 'à', 'chez', 'être', 'avoir', 'faire', 'si', 'comme', 'propos',
                    'rejoindre', 'poste', 'offre', 'emploi', 'travail', 'équipe', 'entreprise', 'compétences',
                    'expérience', 'développement', 'développeur', 'ingénieur', 'logiciel', 'missions', 'profil',
                    'candidature', 'cdi', 'cdd', 'ans', 'français', 'france', 'afin', 'ainsi', 'tous', 'toutes',
                    'tout', 'autre', 'autres', 'même', 'aussi', 'bien', 'sans', 'sous', 'entre', 'vers', 'lors',
                    'lorsque', 'alors', 'donc', 'déjà', 'encore', 'toujours', 'jamais', 'rien', 'personne',
                    'chacun', 'chaque', 'plusieurs', 'quelques', 'bon', 'bonne', 'nouveau', 'nouvelle', 'grand',
                    'grande', 'petit', 'petite', 'premier', 'première', 'dernier', 'dernière', 'fort', 'forte',
                    'tel', 'telle', 'ceci', 'cela', 'ça', 'celui', 'celle', 'ceux', 'celles', 'ici', 'là', 'demain',
                    'hier', 'aujourd', 'hui', 'maintenant', 'bientôt', 'vite', 'ensemble', 'beaucoup', 'trop',
                    'assez', 'peu', 'très', 'moins', 'autant', 'tant', 'mieux', 'meilleur', 'meilleure', 'selon',
                    'parmi', 'contre', 'avant', 'après', 'depuis', 'pendant', 'durant', 'envers', 'hors', 'sauf',
                    'excepté', 'hormis', 'outre', 'malgré', 'moyennant', 'suivant', 'touchant', 'concernant', 'vu',
                    'étant', 'ayant',
                ],
                'pt' => [
                    'não', 'com', 'para', 'uma', 'um', 'os', 'as', 'dos', 'das', 'em', 'no', 'na', 'nos', 'nas',
                    'ao', 'aos', 'pela', 'pelo', 'que', 'como', 'mais', 'mas', 'se', 'seu', 'sua', 'seus', 'suas',
                    'também', 'até', 'sobre', 'entre', 'quando', 'onde', 'muito', 'experiência', 'desenvolvimento',
                    'desenvolvedor', 'trabalho', 'equipe', 'empresa', 'requisitos', 'conhecimento', 'projeto',
                    'cliente', 'vagas', 'vaga', 'candidato', 'júnior', 'pleno', 'sênior', 'são', 'está', 'ser',
                    'ter', 'fazer', 'nós', 'você', 'vocês', 'pelos', 'pelas', 'num', 'numa', 'nuns', 'numas', 'dum',
                    'duma', 'duns', 'dumas', 'às', 'isto', 'isso', 'aquilo', 'esta', 'estes', 'estas', 'esse',
                    'essa', 'esses', 'essas', 'aquele', 'aquela', 'aqueles', 'aquelas', 'meu', 'minha', 'meus',
                    'minhas', 'teu', 'tua', 'teus', 'tuas', 'nosso', 'nossa', 'nossos', 'nossas', 'dele', 'dela',
                    'deles', 'delas', 'lhe', 'lhes', 'me', 'mim', 'comigo', 'contigo', 'consigo', 'conosco',
                    'convosco', 'muita', 'muitos', 'muitas', 'pouco', 'pouca', 'poucos', 'poucas', 'tanto',
                    'tanta', 'tantos', 'tantas', 'todo', 'toda', 'todos', 'todas', 'outro', 'outra', 'outros',
                    'outras', 'qualquer', 'quaisquer', 'cada', 'algum', 'alguma', 'alguns', 'algumas', 'nenhum',
                    'nenhuma', 'nenhuns', 'nenhumas', 'vez', 'vezes', 'bem', 'mal', 'melhor', 'pior', 'maior',
                    'menor', 'mesmo', 'mesma', 'mesmos', 'mesmas', 'próprio', 'própria', 'próprios', 'próprias',
                    'só', 'somente', 'apenas', 'ainda', 'já', 'sempre', 'nunca', 'jamais', 'aqui', 'ali', 'lá',
                    'acolá', 'hoje', 'amanhã', 'ontem', 'agora', 'depois', 'antes', 'durante', 'enquanto', 'logo',
                    'então', 'assim', 'portanto', 'porque', 'porquê', 'pois', 'embora', 'apesar', 'contudo',
                    'entretanto', 'todavia', 'porém', 'nem', 'ora', 'quer', 'seja', 'for', 'fosse', 'era', 'eram',
                    'foi', 'foram', 'sendo', 'estar', 'estou', 'estamos', 'estão', 'estava', 'estavam', 'fica',
                    'ficar', 'tenho', 'tem', 'temos', 'têm', 'tinha', 'tinham', 'houve', 'haver', 'há', 'havia',
                    'faço', 'faz', 'fazemos', 'fazem', 'fez', 'fizeram', 'poder', 'posso', 'pode', 'podemos',
                    'podem', 'podia', 'podiam', 'dever', 'devo', 'deve', 'devemos', 'devem', 'quero', 'quer',
                    'queremos', 'querem', 'preciso', 'precisa', 'precisamos', 'precisam',
                ],
            ];

            $conjuntos = [];
            foreach ($listas as $idioma => $palabras) {
                $conjuntos[$idioma] = array_flip(array_values(array_unique($palabras)));
            }
        }

        preg_match_all('/[\p{L}]+/u', $texto, $coincidencias);
        $conteo = array_count_values($coincidencias[0] ?? []);

        $scores = ['en' => 0.0, 'es' => 0.0, 'fr' => 0.0, 'pt' => 0.0, 'de' => 0.0];
        foreach ($conjuntos as $idioma => $conjunto) {
            $score = 0.0;
            foreach ($conteo as $palabra => $veces) {
                if (isset($conjunto[$palabra])) {
                    $score += min($veces, 6);
                }
            }
            $scores[$idioma] = (float) $score;
        }

        $scores['es'] += min(6, preg_match_all('/[¿¡ñ]/u', $texto));
        $scores['es'] += min(4, 0.4 * preg_match_all('/[áéíóú]/u', $texto));
        $scores['de'] += min(6, preg_match_all('/[äöüß]/u', $texto));
        $scores['fr'] += min(4, preg_match_all('/[œëïÿêâîôûù]/u', $texto));
        $scores['pt'] += min(8, preg_match_all('/[ãõ]/u', $texto));

        arsort($scores);
        $idiomasOrdenados = array_keys($scores);
        $principal = $idiomasOrdenados[0];

        if ($scores[$principal] < 4) {
            return 'otro';
        }

        return in_array($principal, ['es', 'en'], true) ? $principal : 'otro';
    }

    public static function detectarModalidad(string $texto, string $porDefecto = 'local'): string
    {
        $lower = mb_strtolower($texto);

        if (preg_match('/\b(freelance|freelancer|freelancing)\b/u', $lower)) {
            return 'freelance';
        }
        if (preg_match('/\b(h[ií]brido|hybrid|semi.?presencial|semi.?remote)\b/u', $lower)) {
            return 'hibrido';
        }
        if (preg_match('/\b(remoto|remota|remote|teletrabajo|work from home|home ?office|homeoffice|fully remote|100% remote|anywhere)\b/u', $lower)) {
            return 'remoto';
        }

        return in_array($porDefecto, ['remoto', 'hibrido', 'local', 'freelance'], true) ? $porDefecto : 'local';
    }

    /** @return array{min: ?float, max: ?float, moneda: ?string} */
    public static function parsearSalario(?string $texto): array
    {
        $texto = (string) $texto;
        $patron = '/(U\$S|US\$|USD|ARS|MXN|COP|CLP|PEN|BOB|EUR|\$|€|Bs\.?)\s*([\d][\d.,]*)(?:\s*(?:-|–|—|a)\s*(?:(?:U\$S|US\$|USD|ARS|MXN|COP|CLP|PEN|BOB|EUR|\$|€|Bs\.?)\s*)?([\d][\d.,]*))?/iu';

        if (! preg_match($patron, $texto, $m)) {
            return ['min' => null, 'max' => null, 'moneda' => null];
        }

        $simbolo = strtoupper(trim($m[1]));
        $moneda = match ($simbolo) {
            'USD', 'US$', 'U$S', '$' => 'USD',
            'BOB', 'BS', 'BS.' => 'BOB',
            'EUR', '€' => 'EUR',
            'ARS', 'MXN', 'COP', 'CLP', 'PEN' => $simbolo,
            default => null,
        };

        $min = self::aNumero($m[2]);
        $max = isset($m[3]) && $m[3] !== '' ? self::aNumero($m[3]) : null;

        if ($min === null || $min <= 0 || $min > 99999999.99) {
            return ['min' => null, 'max' => null, 'moneda' => null];
        }
        if ($max !== null && ($max <= 0 || $max > 99999999.99)) {
            $max = null;
        }
        if ($max !== null && $max < $min) {
            [$min, $max] = [$max, $min];
        }

        return ['min' => $min, 'max' => $max, 'moneda' => $moneda];
    }

    public static function fechaDesde(mixed $valor, ?CarbonImmutable $porDefecto = null): string
    {
        $porDefecto ??= CarbonImmutable::now();

        if ($valor instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($valor)->toDateString();
        }

        if (is_numeric($valor)) {
            $timestamp = (int) $valor;
            if ($timestamp > 0) {
                return CarbonImmutable::createFromTimestampUTC($timestamp)->toDateString();
            }
        }

        if (is_string($valor) && trim($valor) !== '') {
            try {
                $fecha = CarbonImmutable::parse(trim($valor));
                if ((int) $fecha->year >= 2000 && (int) $fecha->year <= 2100) {
                    return $fecha->toDateString();
                }
            } catch (Throwable) {
                // Se usa la fecha por defecto.
            }
        }

        return $porDefecto->toDateString();
    }

    /** @param array<int, mixed> $etiquetas */
    public static function esTituloTecnologico(string $titulo, array $etiquetas = []): bool
    {
        $titulo = trim($titulo);
        if ($titulo === '') {
            return false;
        }
        if (preg_match(self::EXCLUIR_TECH, $titulo)) {
            return false;
        }
        if (preg_match(self::TITULO_TECH, $titulo)) {
            return true;
        }

        foreach ($etiquetas as $etiqueta) {
            if (! is_scalar($etiqueta)) {
                continue;
            }
            if (in_array(mb_strtolower(trim((string) $etiqueta)), self::ETIQUETAS_TECH, true)) {
                return true;
            }
        }

        return false;
    }

    public static function normalizarMoneda(?string $valor): ?string
    {
        $valor = strtoupper(trim((string) $valor));
        if ($valor === '') {
            return null;
        }
        if (in_array($valor, ['US$', 'U$S', '$'], true)) {
            return 'USD';
        }
        if ($valor === '€') {
            return 'EUR';
        }
        if (in_array($valor, ['BS', 'BS.'], true)) {
            return 'BOB';
        }

        return preg_match('/^[A-Z]{3}$/', $valor) ? $valor : null;
    }

    private static function aNumero(string $valor): ?float
    {
        $limpio = str_replace(',', '', trim($valor));
        if (substr_count($limpio, '.') > 1) {
            $limpio = str_replace('.', '', $limpio);
        }

        return is_numeric($limpio) ? (float) $limpio : null;
    }
}
