<?php

namespace App\Repositories\Contracts;

use App\Models\RegistroError;
use Illuminate\Database\Eloquent\Collection;

interface RegistroErrorRepositoryInterface
{
    /** @return Collection<int, RegistroError> */
    public function listarRecientes(int $limite = 50): Collection;

    /** @param array<string, mixed> $datos */
    public function registrar(array $datos): RegistroError;

    public function marcarResuelto(RegistroError $error): RegistroError;
}
