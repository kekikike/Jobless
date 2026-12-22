<?php

namespace App\Services\Ingesta\Conectores;

use App\Models\FuentePortal;
use App\Services\Ingesta\ConectorBase;
use App\Services\Ingesta\UtilIngesta;
use RuntimeException;

class JobicyConnector extends ConectorBase
{
    public function clave(): string
    {
        return 'jobicy';
    }

    public function obtenerOfertas(FuentePortal $fuente, int $limite): array
    {
        $endpoint = (string) config(
            'services.ingesta.endpoints.jobicy',
            'https://jobicy.com/api/v2/remote-jobs?count=50&industry=engineering'
        );
        $json = $this->obtener($endpoint, ['Accept' => 'application/json'])->json();
        $jobs = is_array($json) ? ($json['jobs'] ?? null) : null;

        if (! is_array($jobs)) {
            throw new RuntimeException('Jobicy devolvió una respuesta inesperada.');
        }

        $ofertas = [];
        $vistos = [];

        foreach ($jobs as $job) {
            if (! is_array($job)) {
                continue;
            }

            $titulo = UtilIngesta::limpiarLinea((string) ($job['jobTitle'] ?? ''), 150);
            if ($titulo === '') {
                continue;
            }

            $industrias = array_values(array_filter(array_map(
                fn ($valor) => is_scalar($valor) ? UtilIngesta::limpiarLinea((string) $valor, 80) : '',
                is_array($job['jobIndustry'] ?? null) ? $job['jobIndustry'] : []
            )));
            $etiquetas = array_values(array_unique(array_map(
                fn (string $valor) => mb_strtolower($valor),
                $industrias
            )));

            if (! UtilIngesta::esTituloTecnologico($titulo, $etiquetas)) {
                continue;
            }

            $url = UtilIngesta::normalizarUrl((string) ($job['url'] ?? ''));
            if ($url === null) {
                continue;
            }

            $empresa = UtilIngesta::limpiarLinea((string) ($job['companyName'] ?? ''), 120) ?: 'Empresa confidencial';
            $clave = mb_strtolower($titulo.'|'.$empresa);
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;

            $descripcion = UtilIngesta::textoDesdeHtml((string) ($job['jobDescription'] ?? ''), 3500);
            if ($descripcion === '') {
                $descripcion = UtilIngesta::limpiarLinea((string) ($job['jobExcerpt'] ?? ''), 600)
                    ?: $titulo.' en '.$empresa.'. Vacante remota publicada en Jobicy.';
            }

            $ubicacion = UtilIngesta::limpiarLinea((string) ($job['jobGeo'] ?? ''), 120);
            if ($ubicacion !== '' && mb_strtolower($ubicacion) !== 'anywhere') {
                $descripcion .= "\n\nUbicación: ".$ubicacion;
            }

            $min = is_numeric($job['salaryMin'] ?? null) ? (float) $job['salaryMin'] : null;
            $max = is_numeric($job['salaryMax'] ?? null) ? (float) $job['salaryMax'] : null;
            $min = $min !== null && $min > 0 ? $min : null;
            $max = $max !== null && $max > 0 ? $max : null;
            $moneda = ($min !== null || $max !== null)
                ? (UtilIngesta::normalizarMoneda(is_string($job['salaryCurrency'] ?? null) ? $job['salaryCurrency'] : null) ?? 'USD')
                : null;

            $ofertas[] = [
                'titulo' => $titulo,
                'empresa' => $empresa,
                'modalidad' => 'remoto',
                'descripcion' => $descripcion,
                'salario_min' => $min,
                'salario_max' => $max,
                'moneda' => $moneda,
                'fecha_publicacion' => UtilIngesta::fechaDesde($job['pubDate'] ?? null),
                'url_origen' => $url,
                'etiquetas' => array_slice($etiquetas, 0, 20),
            ];

            if (count($ofertas) >= $limite) {
                break;
            }
        }

        if ($ofertas === []) {
            throw new RuntimeException('Jobicy no devolvió vacantes de ingeniería reconocibles.');
        }

        return $ofertas;
    }
}
