<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enlaces_profesionales', function (Blueprint $table) {
            $table->id('id_enlace');
            $table->foreignId('id_perfil')
                ->constrained('perfiles', 'id_perfil')
                ->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->string('url', 255);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enlaces_profesionales');
    }
};
