<?php

namespace Database\Seeders;

use App\Models\EtapaPostulacion;
use App\Models\Modalidad;
use Illuminate\Database\Seeder;

class CatalogosSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['remoto', 'hibrido', 'local', 'freelance'] as $nombre) {
            Modalidad::firstOrCreate(['nombre' => $nombre]);
        }

        $etapas = [
            ['nombre' => 'postulado', 'orden' => 1],
            ['nombre' => 'en_revision', 'orden' => 2],
            ['nombre' => 'entrevista', 'orden' => 3],
            ['nombre' => 'oferta', 'orden' => 4],
            ['nombre' => 'cerrado', 'orden' => 5],
        ];

        foreach ($etapas as $etapa) {
            EtapaPostulacion::firstOrCreate(
                ['nombre' => $etapa['nombre']],
                ['orden' => $etapa['orden']]
            );
        }
    }
}
