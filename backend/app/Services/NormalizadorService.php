<?php

namespace App\Services;

class NormalizadorService
{
    /**
     * Convierte Markdown y metadatos de Firecrawl en un arreglo normalizado acorde al UML.
     *
     * @param  array{markdown: string, metadata: array<string, mixed>, url: string}  $crudo
     * @return array<string, mixed>
     */
    public function normalizarOfertaDesdeMarkdown(array $crudo): array
    {
        $markdown = trim($crudo['markdown'] ?? '');
        $metadata = $crudo['metadata'] ?? [];
        $url = trim((string) ($crudo['url'] ?? ''));

        $titulo = $this->extraerTitulo($markdown, $metadata);
        $empresa = $this->extraerEmpresa($metadata, $url);
        $modalidad = $this->detectarModalidad($markdown.' '.$titulo);
        $salario = $this->extraerSalario($markdown);
        $descripcion = $this->limpiarTexto($markdown, 2500);

        return [
            'titulo' => mb_substr($titulo, 0, 150),
            'empresa' => mb_substr($empresa, 0, 120),
            'modalidad' => $modalidad,
            'descripcion' => $descripcion !== '' ? $descripcion : 'Oferta extraída automáticamente desde '.$url,
            'salario_min' => $salario['min'],
            'salario_max' => $salario['max'],
            'moneda' => $salario['moneda'],
            'url_origen' => $url,
            'fecha_publicacion' => now()->toDateString(),
            'fecha_extraccion' => now(),
            'vigente' => true,
        ];
    }

    /** @param array<string, mixed> $metadata */
    private function extraerTitulo(string $markdown, array $metadata): string
    {
        if (! empty($metadata['title']) && is_string($metadata['title'])) {
            return trim(preg_replace('/\s*[\|\-–]\s*.+$/', '', $metadata['title']) ?? $metadata['title']);
        }

        if (preg_match('/^#\s+(.+)$/m', $markdown, $matches)) {
            return trim($matches[1]);
        }

        return 'Vacante tecnológica';
    }

    /** @param array<string, mixed> $metadata */
    private function extraerEmpresa(array $metadata, string $url): string
    {
        if (! empty($metadata['ogSiteName']) && is_string($metadata['ogSiteName'])) {
            return trim($metadata['ogSiteName']);
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== ''
            ? ucfirst(preg_replace('/^www\./', '', $host) ?? $host)
            : 'Empresa Tech';
    }

    private function detectarModalidad(string $texto): string
    {
        $lower = mb_strtolower($texto);

        if (str_contains($lower, 'freelance')) {
            return 'freelance';
        }
        if (str_contains($lower, 'híbrido') || str_contains($lower, 'hibrido') || str_contains($lower, 'hybrid')) {
            return 'hibrido';
        }
        if (str_contains($lower, 'remoto') || str_contains($lower, 'remote')) {
            return 'remoto';
        }

        return 'local';
    }

    /** @return array{min: ?float, max: ?float, moneda: ?string} */
    private function extraerSalario(string $markdown): array
    {
        if (preg_match('/(\$|USD|Bs\.?|BOB)\s?([\d,]+)(?:\s*[-–]\s*(?:\$|USD|Bs\.?|BOB)?\s?([\d,]+))?/i', $markdown, $m)) {
            $monedaRaw = strtoupper(trim($m[1]));
            $moneda = str_starts_with($monedaRaw, 'B') ? 'BOB' : 'USD';
            $min = (float) str_replace(',', '', $m[2]);
            $max = isset($m[3]) && $m[3] !== '' ? (float) str_replace(',', '', $m[3]) : $min;

            return ['min' => $min, 'max' => $max, 'moneda' => $moneda];
        }

        return ['min' => null, 'max' => null, 'moneda' => null];
    }

    private function limpiarTexto(string $texto, int $limite): string
    {
        $limpio = preg_replace('/!\[[^\]]*\]\([^)]+\)/', '', $texto) ?? $texto;
        $limpio = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $limpio) ?? $limpio;
        $limpio = preg_replace('/[#*_`>]+/', '', $limpio) ?? $limpio;
        $limpio = preg_replace('/\s{2,}/', ' ', $limpio) ?? $limpio;

        return mb_substr(trim($limpio), 0, $limite);
    }
}
