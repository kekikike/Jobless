<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ofertas_laborales', function (Blueprint $table) {
            $table->id('id_oferta');
            $table->unsignedBigInteger('id_fuente')->nullable();
            $table->unsignedBigInteger('id_empresa');
            $table->unsignedBigInteger('id_modalidad');
            $table->string('titulo', 150);
            $table->text('descripcion');
            $table->decimal('salario_min', 10, 2)->nullable();
            $table->decimal('salario_max', 10, 2)->nullable();
            $table->char('moneda', 3)->nullable();
            $table->date('fecha_publicacion')->nullable();
            $table->dateTime('fecha_extraccion');
            $table->string('url_origen', 500)->nullable();
            $table->char('hash_unico', 64)->unique();
            $table->boolean('vigente')->default(true);
            $table->timestamps();

            $table->foreign('id_fuente')
                ->references('id_fuente')
                ->on('fuentes_portales')
                ->nullOnDelete();

            $table->foreign('id_empresa')
                ->references('id_empresa')
                ->on('empresas')
                ->restrictOnDelete();

            $table->foreign('id_modalidad')
                ->references('id_modalidad')
                ->on('modalidades')
                ->restrictOnDelete();

            $table->index(['id_modalidad', 'vigente']);
            $table->index('fecha_publicacion');
        });

        Schema::create('habilidad_oferta', function (Blueprint $table) {
            $table->unsignedBigInteger('id_oferta');
            $table->unsignedBigInteger('id_habilidad');
            $table->boolean('obligatoria')->default(true);

            $table->primary(['id_oferta', 'id_habilidad']);

            $table->foreign('id_oferta')
                ->references('id_oferta')
                ->on('ofertas_laborales')
                ->cascadeOnDelete();

            $table->foreign('id_habilidad')
                ->references('id_habilidad')
                ->on('habilidades')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habilidad_oferta');
        Schema::dropIfExists('ofertas_laborales');
    }
};
