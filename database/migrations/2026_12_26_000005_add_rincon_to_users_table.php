<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // {tapa, objetos: [{id, tipo, valor, x, y, giro, escala, estilo?}]}. Nulo = nunca lo editó: la app arma uno con "piezas".
            $table->json('rincon')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('rincon'));
    }
};
