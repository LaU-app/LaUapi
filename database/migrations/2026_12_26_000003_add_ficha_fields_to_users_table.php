<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNAS = ['bio', 'intereses', 'piezas', 'retrato', 'imagen_original', 'oculta_carrera', 'oculta_universidad'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 160)->nullable();
            $table->json('intereses')->nullable();      // materias o temas elegidos a mano
            $table->json('piezas')->nullable();         // objetos de campus de la ficha (máximo 3)
            $table->json('retrato')->nullable();        // {modo: recorte|marco, x, y, escala}
            $table->string('imagen_original')->nullable(); // foto sin recortar, para deshacer
            $table->boolean('oculta_carrera')->default(false);
            $table->boolean('oculta_universidad')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(self::COLUMNAS));
    }
};
