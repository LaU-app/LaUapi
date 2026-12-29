<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MesaMiembro extends Model
{
    protected $table = 'mesa_miembros';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['pausa' => 'boolean', 'sentado_en' => 'immutable_datetime', 'visto_en' => 'immutable_datetime', 'se_fue_en' => 'immutable_datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function mesa()
    {
        return $this->belongsTo(Mesa::class);
    }
}
