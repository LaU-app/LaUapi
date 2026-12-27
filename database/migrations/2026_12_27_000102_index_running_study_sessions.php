<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** «Cuánta gente está en enfoque ahora» se consulta seguido y sin filtrar por persona. */
return new class extends Migration
{
    private const INDICE = 'study_sessions_status_started_at_index';

    public function up(): void
    {
        if (! collect(Schema::getIndexes('study_sessions'))->pluck('name')->contains(self::INDICE)) {
            Schema::table('study_sessions', fn (Blueprint $table) => $table->index(['status', 'started_at'], self::INDICE));
        }
    }

    public function down(): void
    {
        if (collect(Schema::getIndexes('study_sessions'))->pluck('name')->contains(self::INDICE)) {
            Schema::table('study_sessions', fn (Blueprint $table) => $table->dropIndex(self::INDICE));
        }
    }
};
