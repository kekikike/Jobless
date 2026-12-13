<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experiencias', function (Blueprint $table) {
            $table->id('id_experiencia');
            $table->foreignId('id_perfil')
                ->constrained('perfiles', 'id_perfil')
                ->cascadeOnDelete();
            $table->string('empresa', 120);
            $table->string('cargo', 100);
            $table->text('descripcion')->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experiencias');
    }
};
