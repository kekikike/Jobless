<?php

namespace App\Services\Ingesta\Conectores;

use App\Models\FuentePortal;
use App\Services\Ingesta\ConectorBase;
use App\Services\Ingesta\UtilIngesta;
use Carbon\CarbonImmutable;
use RuntimeException;

class WorkanaConnector extends ConectorBase
{
    private const LISTADO_DEFECTO = 'https://www.workana.com/jobs?category=it-programming';

    public function clave(): string
    {
        return 'workana';
    }

    public function obtenerOfertas(FuentePortal $fuente, int $limite): array
    {
        $base = trim((string) $fuente->url_base);
        if ($base === '' || ! str_contains(strtolower($base), 'workana.com') || ! str_contains($base, '/jobs')) {
            $base = self::LISTADO_DEFECTO;
        }

        $ofertas = [];
        $vistos = [];
        $pagina = 1;
        $maxPaginas = max(1, (int) ceil($limite / 8) + 1);

        while (count($ofertas) < $limite && $pagina <= $maxPaginas) {
            $urlPagina = $pagina === 1
                ? $base
                : $base.(str_contains($base, '?') ? '&' : '?').'page='.$pagina;

            $html = $this->obtener($urlPagina, ['Accept' => 'text/html,application/xhtml+xml'])->body();

            if (! preg_match("#:results-initials='([^']+)'#s", $html, $m)) {
                if ($pagina === 1) {
                    throw new RuntimeException('No se encontraron resultados embebidos en el listado de Workana.');
                }
                break;
            }

            $data = json_decode(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            $resultados = is_array($data) && is_array($data['results'] ?? null) ? $data['results'] : [];
            if ($resultados === []) {
                break;
            }

            foreach ($resultados as $item) {
                if (! is_array($item) || empty($item['slug'])) {
                    continue;
                }

                $slug = trim((string) $item['slug']);
                if ($slug === '' || isset($vistos[$slug])) {
                    continue;
                }
                $vistos[$slug] = true;

                $titulo = $this->extraerTitulo((string) ($item['title'] ?? ''), $slug);
                if ($titulo === '') {
                    continue;
                }

                $autor = UtilIngesta::limpiarLinea((string) ($item['authorName'] ?? ''), 60);
                $empresa = $autor !== '' ? 'Cliente Workana ('.$autor.')' : 'Cliente Workana';

                $descripcion = UtilIngesta::textoDesdeHtml((string) ($item['description'] ?? ''), 3000);
                $presupuesto = UtilIngesta::limpiarLinea((string) ($item['budget'] ?? ''), 100);

                $habilidades = [];
                foreach (is_array($item['skills'] ?? null) ? $item['skills'] : [] as $skill) {
                    if (is_array($skill) && ! empty($skill['anchorText']) && is_scalar($skill['anchorText'])) {
                        $nombre = UtilIngesta::limpiarLinea((string) $skill['anchorText'], 60);
                        if ($nombre !== '') {
                            $habilidades[] = $nombre;
                        }
                    }
                }
                $habilidades = array_values(array_unique($habilidades));

                $partes = [];
                if ($descripcion !== '') {
                    $partes[] = $descripcion;
                }
                if ($presupuesto !== '') {
                    $partes[] = 'Presupuesto: '.$presupuesto;
                }
                if ($habilidades !== []) {
                    $partes[] = 'Habilidades solicitadas: '.implode(', ', $habilidades);
                }
                if ($partes === []) {
                    $partes[] = $titulo.' — proyecto freelance publicado en Workana.';
                }

                $salario = UtilIngesta::parsearSalario($presupuesto);

                $ofertas[] = [
                    'titulo' => $titulo,
                    'empresa' => $empresa,
                    'modalidad' => 'freelance',
                    'descripcion' => mb_substr(implode("\n\n", $partes), 0, 4000),
                    'salario_min' => $salario['min'],
                    'salario_max' => $salario['max'],
                    'moneda' => $salario['moneda'],
                    'fecha_publicacion' => $this->fechaPublicacion($item['postedDate'] ?? $item['publishedDate'] ?? null),
                    'url_origen' => 'https://www.workana.com/job/'.rawurlencode($slug),
                    'etiquetas' => array_slice($habilidades, 0, 20),
                ];

                if (count($ofertas) >= $limite) {
                    break;
                }
            }

            if (count($resultados) < 8) {
                break;
            }
            $pagina++;
        }

        if ($ofertas === []) {
            throw new RuntimeException('Workana no devolvió proyectos IT reconocibles.');
        }

        return $ofertas;
    }

    private function extraerTitulo(string $tituloHtml, string $slug): string
    {
        $decodificado = html_entity_decode($tituloHtml, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/title="([^"]+)"/', $decodificado, $m)) {
            $titulo = UtilIngesta::limpiarLinea($m[1], 150);
            if ($titulo !== '') {
                return $titulo;
            }
        }

        $titulo = UtilIngesta::limpiarLinea($decodificado, 150);
        if ($titulo !== '') {
            return $titulo;
        }

        return UtilIngesta::limpiarLinea(str_replace('-', ' ', $slug), 150);
    }

    private function fechaPublicacion(mixed $valor): string
    {
        $texto = mb_strtolower(UtilIngesta::limpiarLinea(is_scalar($valor) ? (string) $valor : '', 80));
        $texto = trim(str_replace(['publicado:', 'publicado :'], '', $texto));

        if ($texto === '' || $texto === 'hoy' || str_contains($texto, 'justo ahora') || str_contains($texto, 'ahora mismo')) {
            return CarbonImmutable::now()->toDateString();
        }
        if ($texto === 'ayer') {
            return CarbonImmutable::now()->subDay()->toDateString();
        }

        if (preg_match('/hace\s+(\d+)\s+(minuto|hora|d[ií]a|semana|mes|año|ano)/u', $texto, $m)) {
            $cantidad = (int) $m[1];
            $unidad = $m[2];
            $fecha = match (true) {
                str_starts_with($unidad, 'minuto') => CarbonImmutable::now()->subMinutes($cantidad),
                str_starts_with($unidad, 'hora') => CarbonImmutable::now()->subHours($cantidad),
                str_starts_with($unidad, 'd') => CarbonImmutable::now()->subDays($cantidad),
                str_starts_with($unidad, 'semana') => CarbonImmutable::now()->subWeeks($cantidad),
                str_starts_with($unidad, 'mes') => CarbonImmutable::now()->subMonths($cantidad),
                default => CarbonImmutable::now()->subYears($cantidad),
            };

            return $fecha->toDateString();
        }

        return UtilIngesta::fechaDesde($texto);
    }
}
