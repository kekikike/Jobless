<?php

namespace App\Adapters;

use App\Adapters\Contracts\ScraperInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirecrawlAdapter implements ScraperInterface
{
    public function scrape(string $url, array $opciones = []): array
    {
        $apiKey = (string) config('services.firecrawl.key');
        $baseUrl = rtrim((string) config('services.firecrawl.url', 'https://api.firecrawl.dev/v2'), '/');
        $timeout = (int) config('services.firecrawl.timeout', 30);

        if ($apiKey === '') {
            throw new RuntimeException('FIRECRAWL_API_KEY no está configurada en el servidor.');
        }

        $payload = array_merge([
            'url' => $url,
            'formats' => ['markdown'],
            'onlyMainContent' => true,
        ], $opciones);

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout($timeout)
            ->retry(2, 500, throw: false)
            ->post("{$baseUrl}/scrape", $payload);

        if ($response->failed()) {
            $detalle = $response->json('error') ?? $response->body();
            throw new RuntimeException("Error de Firecrawl ({$response->status()}): {$detalle}");
        }

        $data = $response->json('data', []);

        return [
            'markdown' => (string) ($data['markdown'] ?? ''),
            'metadata' => is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            'url' => (string) ($data['metadata']['sourceURL'] ?? $url),
        ];
    }
}
