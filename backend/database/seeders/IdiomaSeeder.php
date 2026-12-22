<?php

namespace Database\Seeders;

use App\Models\Idioma;
use Illuminate\Database\Seeder;

class IdiomaSeeder extends Seeder
{
    public function run(): void
    {
        $idiomas = [
            'Español',
            'Inglés',
            'Portugués',
            'Francés',
            'Alemán',
            'Italiano',
            'Chino Mandarín',
            'Japonés',
            'Coreano',
            'Ruso',
            'Quechua',
            'Aymara',
        ];

        foreach ($idiomas as $nombre) {
            Idioma::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
