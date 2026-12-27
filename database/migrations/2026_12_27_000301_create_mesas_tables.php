<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mesas para estudiar en grupo. El reloj no se guarda: sale de empezo_en y del ritmo (ver RelojDeMesa).
        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 6)->unique();
            $table->foreignId('anfitrion_id')->constrained('users')->cascadeOnDelete();
            $table->string('nombre', 40);
            $table->boolean('visible')->default(true); // la ven sus amistades; si no, se entra solo con el código
            $table->unsignedSmallInteger('enfoque_min');
            $table->unsignedSmallInteger('corto_min');
            $table->unsignedSmallInteger('largo_min');
            $table->unsignedTinyInteger('ciclos');
            $table->timestamp('empezo_en')->nullable();
            $table->timestamp('cerrada_en')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('mesa_miembros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mesa_id')->constrained('mesas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tema', 40)->nullable();
            $table->boolean('pausa')->default(false);
            $table->timestamp('sentado_en');
            $table->timestamp('visto_en');
            $table->timestamp('se_fue_en')->nullable();
            $table->unique(['mesa_id', 'user_id']);
            $table->index(['user_id', 'se_fue_en']);
        });
        Schema::table('study_sessions', function (Blueprint $table) {
            $table->foreignId('mesa_id')->nullable()->constrained('mesas')->nullOnDelete();
            $table->timestamp('ends_at')->nullable(); // fin fijo: lo comparte toda la mesa
        });
    }

    public function down(): void
    {
        Schema::table('study_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mesa_id');
            $table->dropColumn('ends_at');
        });
        Schema::dropIfExists('mesa_miembros');
        Schema::dropIfExists('mesas');
    }
};
