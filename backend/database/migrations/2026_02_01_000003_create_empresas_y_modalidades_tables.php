<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id('id_empresa');
            $table->string('nombre', 120)->unique();
        });

        Schema::create('modalidades', function (Blueprint $table) {
            $table->id('id_modalidad');
            $table->string('nombre', 30)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modalidades');
        Schema::dropIfExists('empresas');
    }
};
