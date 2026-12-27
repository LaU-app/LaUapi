<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sticker propio, armado en el teléfono a partir de una foto. */
class Sticker extends Model
{
    protected $fillable = ['user_id', 'clave'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
