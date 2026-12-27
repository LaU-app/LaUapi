<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Post guardado. Es privado: solo lo ve quien lo guardó. */
class Guardado extends Model
{
    protected $fillable = ['user_id', 'post_id'];
}
