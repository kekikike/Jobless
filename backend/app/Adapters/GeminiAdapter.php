<?php

namespace App\Adapters;

use App\Adapters\Contracts\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiAdapter implements AIProviderInterface
{
    public function generarTexto(string $prompt, array $opciones = []): string
    {
        $maxTokens = (int) ($opciones['max_tokens'] ?? 700);
        $temperature = (float) ($opciones['temperature'] ?? 0.4);

        $data = $this->llamarApi($prompt, [
            'maxOutputTokens' => $maxTokens,
            'temperature' => $temperature,
        ]);

        $texto = $this->extraerTexto($data);

        if ($texto === '') {
            throw new RuntimeException('Gemini devolvió una respuesta vacía.');
        }

        return trim($texto);
    }

    public function generarJson(string $prompt, array $opciones = []): array
    {
        $maxTokens = (int) ($opciones['max_tokens'] ?? 600);
        $temperature = (float) ($opciones['temperature'] ?? 0.2);

        $data = $this->llamarApi($prompt, [
            'maxOutputTokens' => $maxTokens,
            'temperature' => $temperature,
            'responseMimeType' => 'application/json',
        ]);

        $texto = trim($this->extraerTexto($data));
        $texto = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $texto) ?? $texto;

        $decodificado = json_decode($texto, true);

        if (! is_array($decodificado)) {
            throw new RuntimeException('Gemini no devolvió un JSON válido.');
        }

        return $decodificado;
    }

    /**
     * @param  array<string, mixed>  $generationConfig
     * @return array<string, mixed>
     */
    private function llamarApi(string $prompt, array $generationConfig): array
    {
        $apiKey = (string) config('services.gemini.key');
        $baseUrl = rtrim((string) config('services.gemini.url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
        $timeout = (int) config('services.gemini.timeout', 30);

        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY no está configurada en el servidor.');
        }

        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        $response = Http::acceptJson()
            ->timeout($timeout)
            ->post("{$endpoint}?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => $generationConfig,
            ]);

        if ($response->failed()) {
            $mensaje = $response->json('error.message') ?? $response->body();
            throw new RuntimeException("Error de Gemini ({$response->status()}): {$mensaje}");
        }

        return (array) $response->json();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function extraerTexto(array $data): string
    {
        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        $fragmentos = [];

        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $fragmentos[] = $part['text'];
            }
        }

        return implode("\n", $fragmentos);
    }
}
