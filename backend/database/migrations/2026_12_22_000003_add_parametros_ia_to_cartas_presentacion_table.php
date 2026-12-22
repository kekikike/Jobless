<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cartas_presentacion', function (Blueprint $table) {
            $table->json('parametros_ia')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cartas_presentacion', function (Blueprint $table) {
            $table->dropColumn('parametros_ia');
        });
    }
};
