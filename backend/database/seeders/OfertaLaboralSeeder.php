<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\FuentePortal;
use App\Models\Habilidad;
use App\Models\Modalidad;
use App\Models\OfertaLaboral;
use Illuminate\Database\Seeder;

class OfertaLaboralSeeder extends Seeder
{
    public function run(): void
    {
        $fuenteRemota = FuentePortal::where('nombre', 'RemoteOK Tech')->first();
        $fuenteWwr = FuentePortal::where('nombre', 'We Work Remotely')->first();
        $fuenteLocal = FuentePortal::where('nombre', 'Trabajopolis Bolivia Tech')->first();
        $fuenteFreelance = FuentePortal::where('nombre', 'Workana Proyectos IT')->first();

        $modalidades = Modalidad::all()->keyBy('nombre');
        $catalogo = Habilidad::all()->keyBy(fn (Habilidad $h) => mb_strtolower($h->nombre));

        $ofertas = [
            [
                'id_fuente' => $fuenteRemota?->id_fuente,
                'empresa' => 'AndesCloud Technologies',
                'modalidad' => 'remoto',
                'titulo' => 'Desarrollador Full Stack Laravel + Vue 3',
                'descripcion' => 'Buscamos un desarrollador Full Stack con experiencia construyendo APIs REST en Laravel y SPAs modernas en Vue 3 con TypeScript. Requisitos: PHP 8.2+, Laravel, Vue.js, TypeScript, MySQL, Docker y Git.',
                'salario_min' => 2200,
                'salario_max' => 3000,
                'moneda' => 'USD',
                'url_origen' => 'https://remoteok.com/remote-dev-jobs/andescloud-laravel-vue',
                'fecha_publicacion' => now()->subDays(2)->toDateString(),
                'skills' => ['PHP', 'Laravel', 'Vue.js', 'TypeScript', 'MySQL', 'Docker', 'Git'],
            ],
            [
                'id_fuente' => $fuenteWwr?->id_fuente,
                'empresa' => 'NovaPay Fintech',
                'modalidad' => 'remoto',
                'titulo' => 'Backend Engineer (Node.js / PostgreSQL)',
                'descripcion' => 'Únete al equipo de pagos digitales diseñando microservicios de alta disponibilidad. Requisitos: Node.js, TypeScript, PostgreSQL, Docker, AWS y Git.',
                'salario_min' => 3200,
                'salario_max' => 4200,
                'moneda' => 'USD',
                'url_origen' => 'https://weworkremotely.com/jobs/novapay-backend-node',
                'fecha_publicacion' => now()->subDays(4)->toDateString(),
                'skills' => ['Node.js', 'TypeScript', 'PostgreSQL', 'Docker', 'AWS', 'Git'],
            ],
            [
                'id_fuente' => $fuenteLocal?->id_fuente,
                'empresa' => 'BancaDigital Bolivia',
                'modalidad' => 'hibrido',
                'titulo' => 'Ingeniero de Software Frontend (React / Tailwind)',
                'descripcion' => 'Desarrollo de interfaces web responsivas para banca en línea y panel corporativo en Santa Cruz / La Paz. Requisitos: JavaScript, TypeScript, React, Tailwind CSS, Git.',
                'salario_min' => 8500,
                'salario_max' => 11500,
                'moneda' => 'BOB',
                'url_origen' => 'https://www.trabajopolis.bo/empleos/bancadigital-frontend-react',
                'fecha_publicacion' => now()->subDays(1)->toDateString(),
                'skills' => ['JavaScript', 'TypeScript', 'React', 'Tailwind CSS', 'Git'],
            ],
            [
                'id_fuente' => $fuenteLocal?->id_fuente,
                'empresa' => 'DataSense Latam',
                'modalidad' => 'local',
                'titulo' => 'Analista de Datos y Python Developer',
                'descripcion' => 'Automatización de pipelines ETL, análisis de mercado y construcción de dashboards ejecutivos. Requisitos: Python, PostgreSQL, Docker y Git.',
                'salario_min' => 9000,
                'salario_max' => 12000,
                'moneda' => 'BOB',
                'url_origen' => 'https://www.trabajopolis.bo/empleos/datasense-python',
                'fecha_publicacion' => now()->subDays(5)->toDateString(),
                'skills' => ['Python', 'PostgreSQL', 'Docker', 'Git'],
            ],
            [
                'id_fuente' => $fuenteFreelance?->id_fuente,
                'empresa' => 'MarketPulse Agency',
                'modalidad' => 'freelance',
                'titulo' => 'Integración de Agente IA y Scraping para E-commerce',
                'descripcion' => 'Proyecto freelance de 6 semanas para construir un scraper estructurado y un analizador de catálogo con LLMs. Requisitos: PHP, Laravel, Python, MySQL, Vue.js, Tailwind CSS.',
                'salario_min' => 1500,
                'salario_max' => 2000,
                'moneda' => 'USD',
                'url_origen' => 'https://www.workana.com/jobs/marketpulse-ia-scraping',
                'fecha_publicacion' => now()->subDays(3)->toDateString(),
                'skills' => ['PHP', 'Laravel', 'Python', 'MySQL', 'Vue.js', 'Tailwind CSS'],
            ],
            [
                'id_fuente' => $fuenteRemota?->id_fuente,
                'empresa' => 'SkyMesh Systems',
                'modalidad' => 'remoto',
                'titulo' => 'DevOps & Cloud Engineer (AWS / Docker)',
                'descripcion' => 'Administración de infraestructura cloud, contenedores y despliegues automatizados. Requisitos: AWS, Docker, Linux, Git, Python, PostgreSQL.',
                'salario_min' => 3500,
                'salario_max' => 4500,
                'moneda' => 'USD',
                'url_origen' => 'https://remoteok.com/remote-dev-jobs/skymesh-devops-aws',
                'fecha_publicacion' => now()->subDays(6)->toDateString(),
                'skills' => ['AWS', 'Docker', 'Linux', 'Git', 'Python', 'PostgreSQL'],
            ],
        ];

        foreach ($ofertas as $item) {
            $empresa = Empresa::firstOrCreate(['nombre' => $item['empresa']]);
            $modalidad = $modalidades[$item['modalidad']] ?? Modalidad::firstOrCreate(['nombre' => $item['modalidad']]);

            $hash = hash('sha256', mb_strtolower(trim($item['titulo']).'|'.trim($empresa->nombre).'|'.trim($item['url_origen'])));

            $oferta = OfertaLaboral::firstOrCreate(
                ['hash_unico' => $hash],
                [
                    'id_fuente' => $item['id_fuente'],
                    'id_empresa' => $empresa->id_empresa,
                    'id_modalidad' => $modalidad->id_modalidad,
                    'titulo' => $item['titulo'],
                    'descripcion' => $item['descripcion'],
                    'salario_min' => $item['salario_min'],
                    'salario_max' => $item['salario_max'],
                    'moneda' => $item['moneda'],
                    'fecha_publicacion' => $item['fecha_publicacion'],
                    'fecha_extraccion' => now(),
                    'url_origen' => $item['url_origen'],
                    'hash_unico' => $hash,
                    'vigente' => true,
                ]
            );

            $sync = [];
            foreach ($item['skills'] as $name) {
                $key = mb_strtolower($name);
                if (isset($catalogo[$key])) {
                    $sync[$catalogo[$key]->id_habilidad] = ['obligatoria' => true];
                }
            }

            if ($sync !== []) {
                $oferta->habilidades()->syncWithoutDetaching($sync);
            }
        }
    }
}
