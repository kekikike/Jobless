<?php

namespace Database\Seeders;

use App\Models\Habilidad;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class ProyectoPortafolioSeeder extends Seeder
{
    public function run(): void
    {
        $lucia = Usuario::where('nombre_usuario', 'lucia')->first();

        if (! $lucia) {
            return;
        }

        $catalogo = Habilidad::all()->keyBy(fn (Habilidad $h) => mb_strtolower($h->nombre));

        $proyectos = [
            [
                'nombre' => 'Jobless — Analizador de Mercado Laboral Tech',
                'descripcion' => 'Plataforma full-stack con Laravel 12, Vue 3, Firecrawl e IA para centralizar vacantes tech, detectar brechas de habilidades y gestionar postulaciones en un tablero Kanban.',
                'url' => 'https://github.com/kekikike/Jobless',
                'skills' => ['Laravel', 'PHP', 'Vue.js', 'TypeScript', 'MySQL', 'Tailwind CSS'],
            ],
            [
                'nombre' => 'Sistema de Facturación API REST',
                'descripcion' => 'API REST modular con autenticación por tokens, generación de reportes y pruebas automatizadas con PHPUnit.',
                'url' => 'https://github.com/lucia-dev/facturacion-api',
                'skills' => ['PHP', 'Laravel', 'MySQL', 'Docker', 'Git'],
            ],
        ];

        foreach ($proyectos as $item) {
            $proyecto = Proyecto::firstOrCreate(
                [
                    'id_usuario' => $lucia->id_usuario,
                    'nombre' => $item['nombre'],
                ],
                [
                    'id_usuario' => $lucia->id_usuario,
                    'nombre' => $item['nombre'],
                    'descripcion' => $item['descripcion'],
                    'url' => $item['url'],
                ]
            );

            $ids = [];
            foreach ($item['skills'] as $skill) {
                $key = mb_strtolower($skill);
                if (isset($catalogo[$key])) {
                    $ids[] = $catalogo[$key]->id_habilidad;
                }
            }

            if ($ids !== []) {
                $proyecto->habilidades()->syncWithoutDetaching($ids);
            }
        }
    }
}
