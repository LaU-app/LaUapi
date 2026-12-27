<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLAS = ['comentarios', 'likes', 'utilidades'];

    public function up(): void
    {
        // La portada lee solo la actividad de las últimas horas: sin índice por fecha recorrería las tablas enteras.
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->index('created_at', "{$tabla}_actividad_index"));
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropIndex("{$tabla}_actividad_index"));
        }
    }
};
