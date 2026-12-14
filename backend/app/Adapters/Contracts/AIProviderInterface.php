<?php

namespace App\Adapters\Contracts;

interface AIProviderInterface
{
    /**
     * Genera texto libre a partir de un prompt usando el LLM configurado.
     *
     * @param  array<string, mixed>  $opciones
     */
    public function generarTexto(string $prompt, array $opciones = []): string;

    /**
     * Genera una respuesta estructurada en formato JSON decodificado.
     *
     * @param  array<string, mixed>  $opciones
     * @return array<string, mixed>
     */
    public function generarJson(string $prompt, array $opciones = []): array;
}
