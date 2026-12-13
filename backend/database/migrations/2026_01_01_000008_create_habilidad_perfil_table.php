<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habilidad_perfil', function (Blueprint $table) {
            $table->foreignId('id_perfil')
                ->constrained('perfiles', 'id_perfil')
                ->cascadeOnDelete();
            $table->foreignId('id_habilidad')
                ->constrained('habilidades', 'id_habilidad')
                ->cascadeOnDelete();
            $table->enum('nivel', ['basico', 'intermedio', 'avanzado']);
            $table->decimal('anios_experiencia', 3, 1)->default(0.0);

            $table->primary(['id_perfil', 'id_habilidad']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habilidad_perfil');
    }
};
