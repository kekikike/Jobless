<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
            HabilidadSeeder::class,
            IdiomaSeeder::class,
            CatalogosSeeder::class,
            UsuarioSeeder::class,
            FuentePortalSeeder::class,
            OfertaLaboralSeeder::class,
            ProyectoPortafolioSeeder::class,
        ]);
    }
}
