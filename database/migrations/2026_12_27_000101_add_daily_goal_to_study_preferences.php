<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('study_preferences', 'daily_goal_minutes')) {
            Schema::table('study_preferences', function (Blueprint $table) {
                // Meta de enfoque por día. Dos bloques de 25 para arrancar; cada quien la cambia.
                $table->unsignedSmallInteger('daily_goal_minutes')->default(50);
            });
        }
    }

    public function down(): void
    {
        Schema::table('study_preferences', fn (Blueprint $table) => $table->dropColumn('daily_goal_minutes'));
    }
};
