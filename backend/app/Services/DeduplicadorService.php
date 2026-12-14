<?php

namespace App\Services;

use App\Models\OfertaLaboral;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;

class DeduplicadorService
{
    public function __construct(
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
    ) {}

    public function generarHash(string $titulo, string $empresa, ?string $urlOrigen = null): string
    {
        $clave = mb_strtolower(
            trim($titulo).'|'.trim($empresa).'|'.trim((string) $urlOrigen)
        );

        return hash('sha256', $clave);
    }

    public function buscarDuplicado(string $hash): ?OfertaLaboral
    {
        return $this->ofertaRepository->buscarPorHash($hash);
    }
}
