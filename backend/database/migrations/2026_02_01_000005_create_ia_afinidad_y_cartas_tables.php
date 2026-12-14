<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calculos_afinidad', function (Blueprint $table) {
            $table->id('id_afinidad');
            $table->unsignedBigInteger('id_perfil');
            $table->unsignedBigInteger('id_oferta');
            $table->decimal('porcentaje', 5, 2)->default(0);
            $table->text('resumen_ia')->nullable();
            $table->boolean('usado_llm')->default(false);
            $table->dateTime('fecha_calculo');

            $table->unique(['id_perfil', 'id_oferta']);

            $table->foreign('id_perfil')
                ->references('id_perfil')
                ->on('perfiles')
                ->cascadeOnDelete();

            $table->foreign('id_oferta')
                ->references('id_oferta')
                ->on('ofertas_laborales')
                ->cascadeOnDelete();
        });

        Schema::create('brechas_habilidad', function (Blueprint $table) {
            $table->unsignedBigInteger('id_afinidad');
            $table->unsignedBigInteger('id_habilidad');
            $table->unsignedTinyInteger('prioridad')->default(1);

            $table->primary(['id_afinidad', 'id_habilidad']);

            $table->foreign('id_afinidad')
                ->references('id_afinidad')
                ->on('calculos_afinidad')
                ->cascadeOnDelete();

            $table->foreign('id_habilidad')
                ->references('id_habilidad')
                ->on('habilidades')
                ->cascadeOnDelete();
        });

        Schema::create('cartas_presentacion', function (Blueprint $table) {
            $table->id('id_carta');
            $table->unsignedBigInteger('id_usuario');
            $table->unsignedBigInteger('id_oferta')->nullable();
            $table->string('titulo', 200)->nullable();
            $table->longText('contenido');
            $table->boolean('generada_con_ia')->default(true);
            $table->dateTime('fecha_generacion');
            $table->dateTime('fecha_edicion')->nullable();

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();

            $table->foreign('id_oferta')
                ->references('id_oferta')
                ->on('ofertas_laborales')
                ->nullOnDelete();
        });

        Schema::create('sugerencias_proyecto', function (Blueprint $table) {
            $table->id('id_sugerencia');
            $table->unsignedBigInteger('id_oferta');
            $table->unsignedBigInteger('id_proyecto');
            $table->decimal('puntaje', 5, 2)->default(0);
            $table->text('justificacion')->nullable();
            $table->dateTime('fecha');

            $table->unique(['id_oferta', 'id_proyecto']);

            $table->foreign('id_oferta')
                ->references('id_oferta')
                ->on('ofertas_laborales')
                ->cascadeOnDelete();

            $table->foreign('id_proyecto')
                ->references('id_proyecto')
                ->on('proyectos')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sugerencias_proyecto');
        Schema::dropIfExists('cartas_presentacion');
        Schema::dropIfExists('brechas_habilidad');
        Schema::dropIfExists('calculos_afinidad');
    }
};
