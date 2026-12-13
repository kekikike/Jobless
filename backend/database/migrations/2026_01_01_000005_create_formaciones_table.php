<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formaciones', function (Blueprint $table) {
            $table->id('id_formacion');
            $table->foreignId('id_perfil')
                ->constrained('perfiles', 'id_perfil')
                ->cascadeOnDelete();
            $table->string('institucion', 120);
            $table->string('titulo', 120);
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formaciones');
    }
};
