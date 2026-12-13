<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->foreignId('id_rol')
                ->constrained('roles', 'id_rol')
                ->restrictOnDelete();
            $table->string('nombre_usuario', 40)->unique();
            $table->string('nombre', 80);
            $table->string('apellido', 80);
            $table->string('email', 120)->unique();
            $table->string('password_hash', 255);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
