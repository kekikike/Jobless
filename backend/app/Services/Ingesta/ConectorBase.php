<?php

namespace App\Services\Ingesta;

use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

abstract class ConectorBase implements ConectorOfertasInterface
{
    /** @param array<string, string> $headers */
    protected function obtener(string $url, array $headers = []): Response
    {
        $headers = array_merge([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
            'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
        ], $headers);

        $response = null;
        $primeraExcepcion = null;

        try {
            $response = $this->cliente()->withHeaders($headers)->get($url);
            if ($response->successful()) {
                return $response;
            }
        } catch (Throwable $e) {
            $primeraExcepcion = $e;
        }

        // Algunos portales detrás de Cloudflare rechazan el fingerprint TLS de PHP/cURL
        // (HTTP 403 / challenge). Se reintenta con el cliente curl del sistema.
        $fallback = $this->obtenerConCurlCli($url, $headers);
        if ($fallback !== null) {
            $respuestaCurl = new Response(new Psr7Response(
                $fallback['status'],
                $fallback['content_type'] !== '' ? ['Content-Type' => $fallback['content_type']] : [],
                $fallback['body']
            ));
            if ($respuestaCurl->successful()) {
                return $respuestaCurl;
            }
            if ($response !== null && $response->failed()) {
                throw new RuntimeException("La fuente respondió HTTP {$response->status()} para {$url}.");
            }
        }

        if ($response !== null) {
            throw new RuntimeException("La fuente respondió HTTP {$response->status()} para {$url}.");
        }

        $detalle = $primeraExcepcion?->getMessage() ?? 'error desconocido';
        throw new RuntimeException("No se pudo conectar con {$url}: {$detalle}", 0, $primeraExcepcion);
    }

    protected function cliente(): PendingRequest
    {
        return Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
            'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
        ])
            ->timeout(max(5, (int) config('services.ingesta.timeout', 25)))
            ->retry(2, 300, throw: false);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{status: int, body: string, content_type: string}|null
     */
    private function obtenerConCurlCli(string $url, array $headers): ?array
    {
        $binario = PHP_OS_FAMILY === 'Windows' ? 'curl.exe' : 'curl';
        $timeout = max(5, (int) config('services.ingesta.timeout', 25));
        $marcador = '__JOBLESS_META__';

        $comando = [
            $binario,
            '-sS',
            '-L',
            '--compressed',
            '--max-time',
            (string) $timeout,
            '--max-redirs',
            '5',
            '-w',
            "\n{$marcador}%{http_code}|%{content_type}",
        ];

        foreach ($headers as $nombre => $valor) {
            $comando[] = '-H';
            $comando[] = $nombre.': '.$valor;
        }
        $comando[] = $url;

        try {
            $proceso = new Process($comando, null, null, null, $timeout + 15);
            $proceso->run();
            if (! $proceso->isSuccessful()) {
                return null;
            }

            $salida = $proceso->getOutput();
            $posicion = strrpos($salida, $marcador);
            if ($posicion === false) {
                return null;
            }

            $cuerpo = substr($salida, 0, $posicion);
            $meta = trim(substr($salida, $posicion + strlen($marcador)));
            [$estado, $contentType] = array_pad(explode('|', $meta, 2), 2, '');

            return [
                'status' => (int) $estado,
                'body' => $cuerpo,
                'content_type' => trim($contentType),
            ];
        } catch (Throwable) {
            return null;
        }
    }
}
