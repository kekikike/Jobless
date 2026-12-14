<?php

namespace Database\Seeders;

use App\Models\FuentePortal;
use Illuminate\Database\Seeder;

class FuentePortalSeeder extends Seeder
{
    public function run(): void
    {
        $fuentes = [
            [
                'nombre' => 'RemoteOK Tech',
                'url_base' => 'https://remoteok.com/remote-dev-jobs',
                'activa' => true,
                'frecuencia_minutos' => 720,
            ],
            [
                'nombre' => 'We Work Remotely',
                'url_base' => 'https://weworkremotely.com/categories/remote-programming-jobs',
                'activa' => true,
                'frecuencia_minutos' => 1440,
            ],
            [
                'nombre' => 'Trabajopolis Bolivia Tech',
                'url_base' => 'https://www.trabajopolis.bo/empleos-tecnologia',
                'activa' => true,
                'frecuencia_minutos' => 1440,
            ],
            [
                'nombre' => 'Workana Proyectos IT',
                'url_base' => 'https://www.workana.com/jobs?category=it-programming',
                'activa' => true,
                'frecuencia_minutos' => 1440,
            ],
        ];

        foreach ($fuentes as $fuente) {
            FuentePortal::firstOrCreate(
                ['url_base' => $fuente['url_base']],
                $fuente
            );
        }
    }
}
