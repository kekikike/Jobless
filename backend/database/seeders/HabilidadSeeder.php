<?php

namespace Database\Seeders;

use App\Models\Habilidad;
use Illuminate\Database\Seeder;

class HabilidadSeeder extends Seeder
{
    public function run(): void
    {
        $habilidades = [
            // Lenguajes
            ['nombre' => 'PHP', 'tipo' => 'lenguaje'],
            ['nombre' => 'JavaScript', 'tipo' => 'lenguaje'],
            ['nombre' => 'TypeScript', 'tipo' => 'lenguaje'],
            ['nombre' => 'Python', 'tipo' => 'lenguaje'],
            ['nombre' => 'Java', 'tipo' => 'lenguaje'],
            ['nombre' => 'C#', 'tipo' => 'lenguaje'],
            ['nombre' => 'Go', 'tipo' => 'lenguaje'],
            ['nombre' => 'Rust', 'tipo' => 'lenguaje'],
            ['nombre' => 'Kotlin', 'tipo' => 'lenguaje'],
            ['nombre' => 'Swift', 'tipo' => 'lenguaje'],
            ['nombre' => 'SQL', 'tipo' => 'lenguaje'],
            ['nombre' => 'HTML5', 'tipo' => 'lenguaje'],
            ['nombre' => 'CSS3', 'tipo' => 'lenguaje'],

            // Frameworks y librerías
            ['nombre' => 'Laravel', 'tipo' => 'framework'],
            ['nombre' => 'Vue.js', 'tipo' => 'framework'],
            ['nombre' => 'React', 'tipo' => 'framework'],
            ['nombre' => 'Angular', 'tipo' => 'framework'],
            ['nombre' => 'Next.js', 'tipo' => 'framework'],
            ['nombre' => 'Nuxt', 'tipo' => 'framework'],
            ['nombre' => 'Node.js', 'tipo' => 'framework'],
            ['nombre' => 'Express.js', 'tipo' => 'framework'],
            ['nombre' => 'NestJS', 'tipo' => 'framework'],
            ['nombre' => 'Django', 'tipo' => 'framework'],
            ['nombre' => 'FastAPI', 'tipo' => 'framework'],
            ['nombre' => 'Spring Boot', 'tipo' => 'framework'],
            ['nombre' => '.NET Core', 'tipo' => 'framework'],
            ['nombre' => 'Tailwind CSS', 'tipo' => 'framework'],

            // Bases de datos
            ['nombre' => 'MySQL', 'tipo' => 'base_de_datos'],
            ['nombre' => 'PostgreSQL', 'tipo' => 'base_de_datos'],
            ['nombre' => 'MongoDB', 'tipo' => 'base_de_datos'],
            ['nombre' => 'Redis', 'tipo' => 'base_de_datos'],
            ['nombre' => 'SQLite', 'tipo' => 'base_de_datos'],
            ['nombre' => 'SQL Server', 'tipo' => 'base_de_datos'],
            ['nombre' => 'Oracle Database', 'tipo' => 'base_de_datos'],

            // Herramientas
            ['nombre' => 'Git', 'tipo' => 'herramienta'],
            ['nombre' => 'Docker', 'tipo' => 'herramienta'],
            ['nombre' => 'Kubernetes', 'tipo' => 'herramienta'],
            ['nombre' => 'GitHub Actions', 'tipo' => 'herramienta'],
            ['nombre' => 'Postman', 'tipo' => 'herramienta'],
            ['nombre' => 'Linux', 'tipo' => 'herramienta'],
            ['nombre' => 'Vite', 'tipo' => 'herramienta'],
            ['nombre' => 'Composer', 'tipo' => 'herramienta'],

            // Cloud
            ['nombre' => 'AWS', 'tipo' => 'cloud'],
            ['nombre' => 'Google Cloud Platform', 'tipo' => 'cloud'],
            ['nombre' => 'Microsoft Azure', 'tipo' => 'cloud'],
            ['nombre' => 'Cloudflare', 'tipo' => 'cloud'],
            ['nombre' => 'Vercel', 'tipo' => 'cloud'],

            // Otros
            ['nombre' => 'API REST', 'tipo' => 'otro'],
            ['nombre' => 'GraphQL', 'tipo' => 'otro'],
            ['nombre' => 'Scrum', 'tipo' => 'otro'],
            ['nombre' => 'Arquitectura MVC', 'tipo' => 'otro'],
            ['nombre' => 'Pruebas Unitarias', 'tipo' => 'otro'],
        ];

        foreach ($habilidades as $habilidad) {
            Habilidad::updateOrCreate(
                ['nombre' => $habilidad['nombre']],
                ['tipo' => $habilidad['tipo']]
            );
        }
    }
}
