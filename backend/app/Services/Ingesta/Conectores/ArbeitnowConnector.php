<?php

namespace App\Services\Ingesta\Conectores;

use App\Models\FuentePortal;
use App\Services\Ingesta\ConectorBase;
use App\Services\Ingesta\UtilIngesta;
use RuntimeException;

class ArbeitnowConnector extends ConectorBase
{
    public function clave(): string
    {
        return 'arbeitnow';
    }

    public function obtenerOfertas(FuentePortal $fuente, int $limite): array
    {
        $endpoint = (string) config('services.ingesta.endpoints.arbeitnow', 'https://www.arbeitnow.com/api/job-board-api');
        $json = $this->obtener($endpoint, ['Accept' => 'application/json'])->json();
        $items = is_array($json) ? ($json['data'] ?? null) : null;

        if (! is_array($items)) {
            throw new RuntimeException('Arbeitnow devolvió una respuesta inesperada.');
        }

        $ofertas = [];
        $vistos = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $titulo = UtilIngesta::limpiarLinea((string) ($item['title'] ?? ''), 150);
            if ($titulo === '') {
                continue;
            }

            $etiquetas = array_values(array_filter(array_map(
                fn ($tag) => is_scalar($tag) ? mb_strtolower(trim((string) $tag)) : '',
                is_array($item['tags'] ?? null) ? $item['tags'] : []
            )));

            if (! UtilIngesta::esTituloTecnologico($titulo, $etiquetas)) {
                continue;
            }

            $empresa = UtilIngesta::limpiarLinea((string) ($item['company_name'] ?? ''), 120) ?: 'Empresa confidencial';
            $clave = mb_strtolower($titulo.'|'.$empresa);
            if (isset($vistos[$clave])) {
                continue;
            }

            $url = UtilIngesta::normalizarUrl((string) ($item['url'] ?? ''));
            if ($url === null) {
                continue;
            }
            $vistos[$clave] = true;

            $descripcion = UtilIngesta::textoDesdeHtml((string) ($item['description'] ?? ''), 3500);
            if ($descripcion === '') {
                $descripcion = $titulo.' en '.$empresa.'. Vacante publicada en Arbeitnow.';
            }

            $ubicacion = UtilIngesta::limpiarLinea((string) ($item['location'] ?? ''), 150);
            if ($ubicacion !== '') {
                $descripcion .= "\n\nUbicación: ".$ubicacion;
            }

            $remoto = filter_var($item['remote'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $modalidad = $remoto
                ? 'remoto'
                : UtilIngesta::detectarModalidad($titulo.' '.$descripcion, 'local');
            $salario = UtilIngesta::parsearSalario($descripcion);

            $tipos = array_values(array_filter(array_map(
                fn ($tipo) => is_scalar($tipo) ? mb_strtolower(trim((string) $tipo)) : '',
                is_array($item['job_types'] ?? null) ? $item['job_types'] : []
            )));

            $ofertas[] = [
                'titulo' => $titulo,
                'empresa' => $empresa,
                'modalidad' => $modalidad,
                'descripcion' => $descripcion,
                'salario_min' => $salario['min'],
                'salario_max' => $salario['max'],
                'moneda' => $salario['moneda'],
                'fecha_publicacion' => UtilIngesta::fechaDesde($item['created_at'] ?? null),
                'url_origen' => $url,
                'etiquetas' => array_slice(array_values(array_unique(array_merge($etiquetas, $tipos))), 0, 20),
            ];

            if (count($ofertas) >= $limite) {
                break;
            }
        }

        if ($ofertas === []) {
            throw new RuntimeException('Arbeitnow no devolvió vacantes tecnológicas reconocibles.');
        }

        return $ofertas;
    }
}
