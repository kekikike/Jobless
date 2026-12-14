<?php

namespace App\Repositories\Eloquent;

use App\Models\RegistroError;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentRegistroErrorRepository implements RegistroErrorRepositoryInterface
{
    public function listarRecientes(int $limite = 50): Collection
    {
        return RegistroError::with('tarea.fuente')
            ->orderByDesc('fecha')
            ->limit($limite)
            ->get();
    }

    public function registrar(array $datos): RegistroError
    {
        return RegistroError::create(array_merge([
            'fecha' => now(),
            'intento' => 1,
            'resuelto' => false,
        ], $datos));
    }

    public function marcarResuelto(RegistroError $error): RegistroError
    {
        $error->update(['resuelto' => true]);

        return $error->refresh();
    }
}
