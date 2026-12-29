<?php

namespace App\Services\Mesas;

use App\Contracts\CanalDeMesa;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Support\Facades\Log;

/** La misma conexión del chat y del estudio. Si falla, la app se pone al día sola con el próximo latido. */
class CanalPusher implements CanalDeMesa
{
    public function cambio(string $codigo, array $foto, string $motivo, ?int $quien = null): void
    {
        $this->emitir($codigo, 'mesa.cambio', ['mesa' => $foto, 'motivo' => $motivo, 'quien' => $quien]);
    }

    public function gesto(string $codigo, int $de, ?int $para, string $tipo): void
    {
        $this->emitir($codigo, 'mesa.gesto', ['de' => $de, 'para' => $para, 'tipo' => $tipo]);
    }

    private function emitir(string $codigo, string $evento, array $datos): void
    {
        if (! config('chatify.pusher.key')) {
            return;
        }
        defer(function () use ($codigo, $evento, $datos) {
            try {
                Chatify::push("private-mesa.{$codigo}", $evento, $datos);
            } catch (\Throwable $error) {
                Log::warning('No se pudo avisar a la mesa', ['mesa' => $codigo, 'evento' => $evento, 'error' => $error->getMessage()]);
            }
        });
    }
}
