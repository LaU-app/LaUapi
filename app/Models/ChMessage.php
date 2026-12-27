<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Mensaje de Chatify. Reemplaza al trait UUID del paquete, que generaba siempre un id nuevo:
 * aquí se respeta el que propone la app, para reconciliar el mensaje optimista, la respuesta HTTP
 * y el evento en vivo por el mismo identificador.
 */
class ChMessage extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected static function booted(): void
    {
        static::creating(function (self $mensaje) {
            // v7 empieza con la hora: desempata mensajes del mismo segundo
            $mensaje->id = (string) ($mensaje->id ?: Str::uuid7());
        });
    }
}
