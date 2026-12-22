<?php

use App\Services\Ingesta\UtilIngesta;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ofertas_laborales', function (Blueprint $table) {
            $table->string('idioma', 5)->nullable()->after('descripcion')->index();
        });

        DB::table('ofertas_laborales')
            ->select(['id_oferta', 'titulo', 'descripcion'])
            ->orderBy('id_oferta')
            ->chunkById(100, function ($ofertas): void {
                foreach ($ofertas as $oferta) {
                    DB::table('ofertas_laborales')
                        ->where('id_oferta', $oferta->id_oferta)
                        ->update([
                            'idioma' => UtilIngesta::detectarIdioma(
                                (string) $oferta->titulo,
                                (string) $oferta->descripcion
                            ),
                        ]);
                }
            }, 'id_oferta');
    }

    public function down(): void
    {
        Schema::table('ofertas_laborales', function (Blueprint $table) {
            $table->dropColumn('idioma');
        });
    }
};
