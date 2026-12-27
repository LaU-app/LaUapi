<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // Contexto del hilo ("Cálculo I"). Opcional: los posts anteriores siguen sin materia.
            $table->string('materia', 80)->nullable()->after('titulo');
            $table->boolean('es_pregunta')->default(false)->after('materia');
            // Lo genera el cliente: un reintento con el mismo uuid devuelve el post ya creado.
            $table->uuid('client_uuid')->nullable();
            $table->unique(['user_id', 'client_uuid']);
            $table->index(['created_at', 'id'], 'posts_cronologico_index');
            $table->index('materia');
        });

        // Heurística (no aprendizaje): un hilo cuenta como pregunta si contiene un signo de interrogación.
        DB::table('posts')
            ->where(fn ($q) => $q->where('titulo', 'like', '%?%')->orWhere('texto', 'like', '%?%')->orWhere('descripcion', 'like', '%?%'))
            ->update(['es_pregunta' => true]);

        Schema::table('comentarios', function (Blueprint $table) {
            // La API aceptaba 500 caracteres, pero la columna guardaba 255: las explicaciones fallaban con error 500.
            $table->text('comentario')->nullable()->change();
            $table->uuid('client_uuid')->nullable();
            $table->unique(['user_id', 'client_uuid']);
        });

        Schema::table('polls', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable();
            $table->unique(['user_id', 'client_uuid']);
        });
    }

    public function down(): void
    {
        // Las llaves foráneas de user_id necesitan un índice propio antes de soltar los compuestos.
        foreach (['polls', 'comentarios', 'posts'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                $table->index('user_id', "{$tabla}_user_id_rollback_index");
            });
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropUnique(['user_id', 'client_uuid']);
                $table->dropColumn('client_uuid');
            });
        }

        // "comentario" se queda como text a propósito: volver a varchar(255) cortaría respuestas ya escritas.
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_cronologico_index');
            $table->dropIndex(['materia']);
        });
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['materia', 'es_pregunta']);
        });
    }
};
