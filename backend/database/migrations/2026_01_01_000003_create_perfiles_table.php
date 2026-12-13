<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perfiles', function (Blueprint $table) {
            $table->id('id_perfil');
            $table->foreignId('id_usuario')
                ->unique()
                ->constrained('usuarios', 'id_usuario')
                ->cascadeOnDelete();
            $table->string('titular', 120)->nullable();
            $table->text('resumen')->nullable();
            $table->string('ubicacion', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perfiles');
    }
};
