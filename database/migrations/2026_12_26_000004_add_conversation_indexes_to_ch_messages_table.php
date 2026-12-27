<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ch_messages', function (Blueprint $table) {
            $table->index(['from_id', 'to_id', 'created_at'], 'ch_messages_conversacion_index');
            $table->index(['to_id', 'seen'], 'ch_messages_no_leidos_index');
        });
    }

    public function down(): void
    {
        Schema::table('ch_messages', function (Blueprint $table) {
            $table->dropIndex('ch_messages_conversacion_index');
            $table->dropIndex('ch_messages_no_leidos_index');
        });
    }
};
