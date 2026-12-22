<?php

namespace App\Services\Ingesta\Conectores;

use App\Models\FuentePortal;
use App\Services\Ingesta\ConectorBase;
use App\Services\Ingesta\UtilIngesta;
use RuntimeException;
use Throwable;

class TrabajopolisConnector extends ConectorBase
{
    private const BASE = 'https://www.trabajopolis.bo';

    private const CATEGORIA_DEFECTO = 'https://www.trabajopolis.bo/categorias/informatica';

    public function clave(): string
    {
        return 'trabajopolis';
    }

    public function obtenerOfertas(FuentePortal $fuente, int $limite): array
    {
        $listado = trim((string) $fuente->url_base);
        $host = strtolower((string) parse_url($listado, PHP_URL_HOST));
        if (
            $listado === '' ||
            ! str_contains($host, 'trabajopolis.bo') ||
            str_contains($listado, '/empleos-tecnologia') ||
            (! str_contains($listado, '/categorias/') && ! str_contains($listado, '/etiquetas/') && ! str_contains($listado, '/trabajos/'))
        ) {
            $listado = self::CATEGORIA_DEFECTO;
        }

        $html = $this->obtener($listado, ['Accept' => 'text/html,application/xhtml+xml'])->body();

        preg_match_all('~href="(/trabajo/\d+/[^"?#]+)"~i', $html, $coincidencias);
        $enlaces = array_values(array_unique(array_map(
            fn (string $ruta) => self::BASE.$ruta,
            $coincidencias[1] ?? []
        )));

        if ($enlaces === []) {
            throw new RuntimeException('No se encontraron vacantes en el listado de Trabajópolis.');
        }

        $candidatos = [];
        foreach ($enlaces as $url) {
            $slug = basename((string) parse_url($url, PHP_URL_PATH));
            $tituloSlug = str_replace('-', ' ', $slug);
            if (! UtilIngesta::esTituloTecnologico($tituloSlug)) {
                continue;
            }
            $candidatos[] = $url;
            if (count($candidatos) >= $limite) {
                break;
            }
        }

        if ($candidatos === []) {
            throw new RuntimeException('Trabajópolis no devolvió vacantes tecnológicas en el listado.');
        }

        $ofertas = [];
        foreach ($candidatos as $url) {
            try {
                $detalle = $this->obtener($url, ['Accept' => 'text/html,application/xhtml+xml'])->body();
            } catch (Throwable) {
                continue;
            }

            $job = $this->extraerJobPosting($detalle);
            if ($job === null) {
                continue;
            }

            $titulo = UtilIngesta::limpiarLinea((string) ($job['title'] ?? ''), 150);
            if ($titulo === '') {
                continue;
            }

            $empresa = UtilIngesta::limpiarLinea((string) ($job['hiringOrganization']['name'] ?? ''), 120)
                ?: 'Empresa confidencial';
            $descripcion = UtilIngesta::textoDesdeHtml(is_string($job['description'] ?? null) ? $job['description'] : '', 3500);
            if ($descripcion === '') {
                $descripcion = $titulo.' en '.$empresa.'. Vacante publicada en Trabajópolis.';
            }

            $ubicacion = $this->extraerUbicacion($job);
            if ($ubicacion !== '') {
                $descripcion .= "\n\nUbicación: ".$ubicacion;
            }

            $modalidad = UtilIngesta::detectarModalidad(
                $titulo.' '.UtilIngesta::textoDesdeHtml(is_string($job['description'] ?? null) ? $job['description'] : '', 1800),
                'local'
            );
            $salario = UtilIngesta::parsearSalario($descripcion);

            $ofertas[] = [
                'titulo' => $titulo,
                'empresa' => $empresa,
                'modalidad' => $modalidad,
                'descripcion' => $descripcion,
                'salario_min' => $salario['min'],
                'salario_max' => $salario['max'],
                'moneda' => $salario['moneda'],
                'fecha_publicacion' => UtilIngesta::fechaDesde($job['datePosted'] ?? null),
                'url_origen' => $url,
                'etiquetas' => [],
            ];
        }

        if ($ofertas === []) {
            throw new RuntimeException('No se pudieron leer las vacantes de Trabajópolis.');
        }

        return $ofertas;
    }

    /** @return array<string, mixed>|null */
    private function extraerJobPosting(string $html): ?array
    {
        preg_match_all('#<script[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $bloques);

        foreach ($bloques[1] ?? [] as $bloque) {
            $data = json_decode(trim($bloque), true);
            if (! is_array($data)) {
                continue;
            }
            $nodos = isset($data['@graph']) && is_array($data['@graph']) ? $data['@graph'] : [$data];
            foreach ($nodos as $nodo) {
                if (is_array($nodo) && ($nodo['@type'] ?? null) === 'JobPosting') {
                    return $nodo;
                }
            }
        }

        return null;
    }

    /** @param array<string, mixed> $job */
    private function extraerUbicacion(array $job): string
    {
        $ubicacion = $job['jobLocation'] ?? null;
        if (is_array($ubicacion) && array_is_list($ubicacion)) {
            $ubicacion = $ubicacion[0] ?? null;
        }
        if (! is_array($ubicacion)) {
            return '';
        }

        $direccion = $ubicacion['address'] ?? null;
        if (! is_array($direccion)) {
            return '';
        }

        $partes = array_values(array_unique(array_filter([
            is_scalar($direccion['addressLocality'] ?? null) ? (string) $direccion['addressLocality'] : '',
            is_scalar($direccion['addressRegion'] ?? null) ? (string) $direccion['addressRegion'] : '',
            is_scalar($direccion['addressCountry'] ?? null) ? (string) $direccion['addressCountry'] : '',
        ])));

        return UtilIngesta::limpiarLinea(implode(', ', $partes), 150);
    }
}
