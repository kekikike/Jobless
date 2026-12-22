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
                'conector' => 'remoteok',
                'activa' => true,
                'frecuencia_minutos' => 720,
            ],
            [
                'nombre' => 'We Work Remotely',
                'url_base' => 'https://weworkremotely.com/categories/remote-programming-jobs',
                'conector' => 'wwr',
                'activa' => true,
                'frecuencia_minutos' => 1440,
            ],
            [
                'nombre' => 'Trabajopolis Bolivia Tech',
                'url_base' => 'https://www.trabajopolis.bo/categorias/informatica',
                'conector' => 'trabajopolis',
                'activa' => true,
                'frecuencia_minutos' => 1440,
            ],
            [
                'nombre' => 'Workana Proyectos IT',
                'url_base' => 'https://www.workana.com/jobs?category=it-programming',
                'conector' => 'workana',
                'activa' => true,
                'frecuencia_minutos' => 1440,
            ],
            [
                'nombre' => 'Arbeitnow Tech',
                'url_base' => 'https://www.arbeitnow.com/jobs',
                'conector' => 'arbeitnow',
                'activa' => true,
                'frecuencia_minutos' => 720,
            ],
            [
                'nombre' => 'Jobicy Engineering',
                'url_base' => 'https://jobicy.com/search/engineering',
                'conector' => 'jobicy',
                'activa' => true,
                'frecuencia_minutos' => 720,
            ],
        ];

        foreach ($fuentes as $fuente) {
            FuentePortal::updateOrCreate(
                ['url_base' => $fuente['url_base']],
                $fuente
            );
        }
    }
}
