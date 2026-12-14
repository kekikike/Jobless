<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapas_postulacion', function (Blueprint $table) {
            $table->id('id_etapa');
            $table->string('nombre', 30)->unique();
            $table->unsignedTinyInteger('orden')->unique();
        });

        Schema::create('postulaciones', function (Blueprint $table) {
            $table->id('id_postulacion');
            $table->unsignedBigInteger('id_usuario');
            $table->unsignedBigInteger('id_oferta');
            $table->unsignedBigInteger('id_carta')->nullable();
            $table->unsignedBigInteger('id_etapa');
            $table->dateTime('fecha_postulacion');
            $table->dateTime('fecha_actualizacion');
            $table->text('notas')->nullable();

            $table->unique(['id_usuario', 'id_oferta']);

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();

            $table->foreign('id_oferta')
                ->references('id_oferta')
                ->on('ofertas_laborales')
                ->cascadeOnDelete();

            $table->foreign('id_carta')
                ->references('id_carta')
                ->on('cartas_presentacion')
                ->nullOnDelete();

            $table->foreign('id_etapa')
                ->references('id_etapa')
                ->on('etapas_postulacion')
                ->restrictOnDelete();

            $table->index(['id_usuario', 'id_etapa']);
        });

        Schema::create('historial_etapas', function (Blueprint $table) {
            $table->id('id_historial');
            $table->unsignedBigInteger('id_postulacion');
            $table->unsignedBigInteger('id_etapa');
            $table->dateTime('fecha_cambio');

            $table->foreign('id_postulacion')
                ->references('id_postulacion')
                ->on('postulaciones')
                ->cascadeOnDelete();

            $table->foreign('id_etapa')
                ->references('id_etapa')
                ->on('etapas_postulacion')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_etapas');
        Schema::dropIfExists('postulaciones');
        Schema::dropIfExists('etapas_postulacion');
    }
};
