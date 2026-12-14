<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuentes_portales', function (Blueprint $table) {
            $table->id('id_fuente');
            $table->string('nombre', 80);
            $table->string('url_base', 255)->unique();
            $table->boolean('activa')->default(true);
            $table->unsignedInteger('frecuencia_minutos')->default(1440);
            $table->timestamps();
        });

        Schema::create('tareas_ingesta', function (Blueprint $table) {
            $table->id('id_tarea');
            $table->unsignedBigInteger('id_fuente')->nullable();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();
            $table->string('estado', 15)->default('en_progreso');
            $table->unsignedInteger('ofertas_extraidas')->default(0);
            $table->unsignedInteger('ofertas_nuevas')->default(0);

            $table->foreign('id_fuente')
                ->references('id_fuente')
                ->on('fuentes_portales')
                ->nullOnDelete();
        });

        Schema::create('registros_errores', function (Blueprint $table) {
            $table->id('id_error');
            $table->unsignedBigInteger('id_tarea')->nullable();
            $table->string('tipo', 40)->default('ingesta');
            $table->text('mensaje');
            $table->unsignedSmallInteger('intento')->default(1);
            $table->dateTime('fecha');
            $table->boolean('resuelto')->default(false);

            $table->foreign('id_tarea')
                ->references('id_tarea')
                ->on('tareas_ingesta')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_errores');
        Schema::dropIfExists('tareas_ingesta');
        Schema::dropIfExists('fuentes_portales');
    }
};
