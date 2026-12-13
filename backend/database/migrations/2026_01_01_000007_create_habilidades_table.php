<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habilidades', function (Blueprint $table) {
            $table->id('id_habilidad');
            $table->string('nombre', 80)->unique();
            $table->enum('tipo', [
                'lenguaje',
                'framework',
                'base_de_datos',
                'herramienta',
                'cloud',
                'otro',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habilidades');
    }
};
