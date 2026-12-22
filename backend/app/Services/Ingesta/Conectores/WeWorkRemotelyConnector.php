<?php

namespace App\Services\Ingesta\Conectores;

use App\Models\FuentePortal;
use App\Services\Ingesta\ConectorBase;
use App\Services\Ingesta\UtilIngesta;
use RuntimeException;
use SimpleXMLElement;

class WeWorkRemotelyConnector extends ConectorBase
{
    public function clave(): string
    {
        return 'wwr';
    }

    public function obtenerOfertas(FuentePortal $fuente, int $limite): array
    {
        $endpoint = (string) config(
            'services.ingesta.endpoints.wwr',
            'https://weworkremotely.com/categories/remote-programming-jobs.rss'
        );

        $xml = $this->obtener($endpoint, [
            'Accept' => 'application/rss+xml, application/xml, text/xml, */*',
        ])->body();

        $previo = libxml_use_internal_errors(true);
        $feed = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);

        if ($feed === false) {
            throw new RuntimeException('No se pudo interpretar el RSS de We Work Remotely.');
        }

        $ofertas = [];
        $vistos = [];

        foreach ($feed->channel->item ?? [] as $item) {
            $tituloCompleto = trim((string) $item->title);
            if ($tituloCompleto === '') {
                continue;
            }

            $empresa = 'Empresa confidencial';
            $titulo = $tituloCompleto;
            if (str_contains($tituloCompleto, ':')) {
                [$empresaRaw, $tituloRaw] = explode(':', $tituloCompleto, 2);
                $empresa = UtilIngesta::limpiarLinea($empresaRaw, 120) ?: $empresa;
                $titulo = UtilIngesta::limpiarLinea($tituloRaw, 150) ?: $titulo;
            } else {
                $titulo = UtilIngesta::limpiarLinea($titulo, 150);
            }

            if ($titulo === '' || ! UtilIngesta::esTituloTecnologico($titulo)) {
                continue;
            }

            $link = trim((string) $item->link);
            $guid = trim((string) $item->guid);
            $url = UtilIngesta::normalizarUrl($guid !== '' ? $guid : $link)
                ?? UtilIngesta::normalizarUrl($link);

            if ($url === null) {
                continue;
            }
            $clave = mb_strtolower($titulo.'|'.$empresa);
            if (isset($vistos[$clave])) {
                continue;
            }
            $vistos[$clave] = true;

            $descripcion = UtilIngesta::textoDesdeHtml((string) $item->description, 3500);
            if ($descripcion === '') {
                $descripcion = $titulo.' en '.$empresa.'. Vacante remota publicada en We Work Remotely.';
            }

            $region = UtilIngesta::limpiarLinea((string) ($item->region ?? ''), 120);
            if ($region !== '' && mb_strtolower($region) !== 'anywhere in the world') {
                $descripcion .= "\n\nUbicación: ".$region;
            }

            $categoria = UtilIngesta::limpiarLinea((string) ($item->category ?? ''), 100);
            $etiquetas = $categoria !== '' ? [mb_strtolower($categoria)] : [];

            $ofertas[] = [
                'titulo' => $titulo,
                'empresa' => $empresa,
                'modalidad' => 'remoto',
                'descripcion' => $descripcion,
                'salario_min' => null,
                'salario_max' => null,
                'moneda' => null,
                'fecha_publicacion' => UtilIngesta::fechaDesde((string) ($item->pubDate ?? '')),
                'url_origen' => $url,
                'etiquetas' => $etiquetas,
            ];

            if (count($ofertas) >= $limite) {
                break;
            }
        }

        if ($ofertas === []) {
            throw new RuntimeException('We Work Remotely no devolvió vacantes reconocibles en su RSS.');
        }

        return $ofertas;
    }
}
