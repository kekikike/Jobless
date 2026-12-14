<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proyectos', function (Blueprint $table) {
            $table->id('id_proyecto');
            $table->unsignedBigInteger('id_usuario');
            $table->string('nombre', 120);
            $table->text('descripcion');
            $table->string('url', 255)->nullable();
            $table->timestamps();

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();
        });

        Schema::create('habilidad_proyecto', function (Blueprint $table) {
            $table->unsignedBigInteger('id_proyecto');
            $table->unsignedBigInteger('id_habilidad');

            $table->primary(['id_proyecto', 'id_habilidad']);

            $table->foreign('id_proyecto')
                ->references('id_proyecto')
                ->on('proyectos')
                ->cascadeOnDelete();

            $table->foreign('id_habilidad')
                ->references('id_habilidad')
                ->on('habilidades')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habilidad_proyecto');
        Schema::dropIfExists('proyectos');
    }
};
