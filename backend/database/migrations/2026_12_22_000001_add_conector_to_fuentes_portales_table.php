<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuentes_portales', function (Blueprint $table) {
            $table->string('conector', 40)->nullable()->after('url_base');
        });

        $mapa = [
            'remoteok.com' => 'remoteok',
            'weworkremotely.com' => 'wwr',
            'trabajopolis.bo' => 'trabajopolis',
            'workana.com' => 'workana',
            'arbeitnow.com' => 'arbeitnow',
            'jobicy.com' => 'jobicy',
        ];

        $fuentes = DB::table('fuentes_portales')->get(['id_fuente', 'url_base']);
        foreach ($fuentes as $fuente) {
            $host = strtolower((string) parse_url((string) $fuente->url_base, PHP_URL_HOST));
            $host = preg_replace('/^www\./', '', $host) ?? $host;
            $conector = null;
            foreach ($mapa as $dominio => $clave) {
                if ($host === $dominio || str_ends_with($host, '.'.$dominio)) {
                    $conector = $clave;
                    break;
                }
            }

            $datos = ['conector' => $conector];

            // La categoría antigua de Trabajópolis devolvía 404; se corrige a la vigente.
            if ($conector === 'trabajopolis' && str_contains((string) $fuente->url_base, '/empleos-tecnologia')) {
                $datos['url_base'] = 'https://www.trabajopolis.bo/categorias/informatica';
            }

            DB::table('fuentes_portales')->where('id_fuente', $fuente->id_fuente)->update($datos);
        }
    }

    public function down(): void
    {
        Schema::table('fuentes_portales', function (Blueprint $table) {
            $table->dropColumn('conector');
        });
    }
};
