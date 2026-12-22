<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idiomas', function (Blueprint $table) {
            $table->id('id_idioma');
            $table->string('nombre', 60)->unique();
        });

        Schema::create('idioma_perfil', function (Blueprint $table) {
            $table->unsignedBigInteger('id_perfil');
            $table->unsignedBigInteger('id_idioma');
            $table->enum('nivel', ['basico', 'intermedio', 'avanzado', 'nativo']);

            $table->primary(['id_perfil', 'id_idioma']);
            $table->foreign('id_perfil')->references('id_perfil')->on('perfiles')->cascadeOnDelete();
            $table->foreign('id_idioma')->references('id_idioma')->on('idiomas')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idioma_perfil');
        Schema::dropIfExists('idiomas');
    }
};
