<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Marca "Me sirve" de una persona sobre un post o una respuesta. */
class Utilidad extends Model
{
    protected $table = 'utilidades';

    protected $fillable = ['user_id', 'post_id', 'comentario_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
