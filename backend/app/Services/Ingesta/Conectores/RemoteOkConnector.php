<?php

namespace App\Services\Ingesta\Conectores;

use App\Models\FuentePortal;
use App\Services\Ingesta\ConectorBase;
use App\Services\Ingesta\UtilIngesta;
use RuntimeException;

class RemoteOkConnector extends ConectorBase
{
    public function clave(): string
    {
        return 'remoteok';
    }

    public function obtenerOfertas(FuentePortal $fuente, int $limite): array
    {
        $endpoint = (string) config('services.ingesta.endpoints.remoteok', 'https://remoteok.com/api');
        $items = $this->obtener($endpoint, ['Accept' => 'application/json'])->json();

        if (! is_array($items)) {
            throw new RuntimeException('RemoteOK devolvió una respuesta inesperada.');
        }

        $ofertas = [];
        $vistos = [];

        foreach ($items as $item) {
            if (! is_array($item) || empty($item['position']) || empty($item['url'])) {
                continue;
            }

            $titulo = UtilIngesta::limpiarLinea((string) $item['position'], 150);
            $etiquetas = array_values(array_filter(array_map(
                fn ($tag) => is_scalar($tag) ? mb_strtolower(trim((string) $tag)) : '',
                is_array($item['tags'] ?? null) ? $item['tags'] : []
            )));

            if (! UtilIngesta::esTituloTecnologico($titulo)) {
                continue;
            }

            $url = UtilIngesta::normalizarUrl((string) ($item['url'] ?? $item['apply_url'] ?? ''));
            if ($url === null) {
                continue;
            }

            $empresa = UtilIngesta::limpiarLinea((string) ($item['company'] ?? ''), 120) ?: 'Empresa confidencial';
            $clave = mb_strtolower($titulo.'|'.$empresa.'|'.$url);
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;

            $descripcion = UtilIngesta::textoDesdeHtml((string) ($item['description'] ?? ''), 3500);
            if ($descripcion === '') {
                $descripcion = $titulo.' en '.$empresa.'. Vacante remota publicada en Remote OK.';
            }
            $ubicacion = UtilIngesta::limpiarLinea((string) ($item['location'] ?? ''), 120);
            if ($ubicacion !== '' && mb_strtolower($ubicacion) !== 'anywhere') {
                $descripcion .= "\n\nUbicación: ".$ubicacion;
            }

            $min = is_numeric($item['salary_min'] ?? null) ? (float) $item['salary_min'] : null;
            $max = is_numeric($item['salary_max'] ?? null) ? (float) $item['salary_max'] : null;
            $min = $min !== null && $min > 0 ? $min : null;
            $max = $max !== null && $max > 0 ? $max : null;

            $ofertas[] = [
                'titulo' => $titulo,
                'empresa' => $empresa,
                'modalidad' => 'remoto',
                'descripcion' => $descripcion,
                'salario_min' => $min,
                'salario_max' => $max,
                'moneda' => ($min !== null || $max !== null) ? 'USD' : null,
                'fecha_publicacion' => UtilIngesta::fechaDesde($item['date'] ?? $item['epoch'] ?? null),
                'url_origen' => $url,
                'etiquetas' => array_slice($etiquetas, 0, 20),
            ];

            if (count($ofertas) >= $limite) {
                break;
            }
        }

        if ($ofertas === []) {
            throw new RuntimeException('RemoteOK no devolvió vacantes tecnológicas reconocibles.');
        }

        return $ofertas;
    }
}
