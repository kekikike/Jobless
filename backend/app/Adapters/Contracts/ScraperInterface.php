<?php

namespace App\Adapters\Contracts;

interface ScraperInterface
{
    /**
     * Extrae contenido limpio (Markdown y metadatos) desde una URL externa.
     *
     * @param  array<string, mixed>  $opciones
     * @return array{markdown: string, metadata: array<string, mixed>, url: string}
     */
    public function scrape(string $url, array $opciones = []): array;
}
