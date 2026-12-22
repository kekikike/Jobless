<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class OfertaLaboralSeeder extends Seeder
{
    /**
     * Las ofertas laborales ya no se siembran con datos ficticios:
     * se obtienen exclusivamente de los portales reales mediante la ingesta
     * (`php artisan ingesta:ejecutar` o el botón «Ejecutar fuentes activas»).
     */
    public function run(): void
    {
        // Intencionalmente vacío.
    }
}
