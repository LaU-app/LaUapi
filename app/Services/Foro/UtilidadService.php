<?php

namespace App\Services\Foro;

use App\Models\Comentario;
use App\Models\Post;
use App\Models\User;
use App\Models\Utilidad;
use App\Services\NotificationService;

/**
 * Marcar y quitar "Me sirve". Ambas operaciones son idempotentes: repetirlas (doble toque, reintento
 * tras un corte) deja el mismo estado y el conteo siempre sale de la base de datos.
 */
class UtilidadService
{
    public function __construct(private NotificationService $notificaciones) {}

    /** @return array{marcada: bool, utilidades_count: int} */
    public function marcar(User $user, Post|Comentario $contenido): array
    {
        $llave = $this->llave($user, $contenido);
        // insertOrIgnore + índice único: dos peticiones simultáneas crean una sola fila.
        $nueva = Utilidad::insertOrIgnore([...$llave, 'created_at' => now(), 'updated_at' => now()]) > 0;
        if ($nueva) {
            $this->notificaciones->createUtilidadNotification($user, $contenido);
        }

        return $this->estado($contenido, true);
    }

    /** @return array{marcada: bool, utilidades_count: int} */
    public function quitar(User $user, Post|Comentario $contenido): array
    {
        Utilidad::where($this->llave($user, $contenido))->delete();

        return $this->estado($contenido, false);
    }

    private function llave(User $user, Post|Comentario $contenido): array
    {
        return ['user_id' => $user->id, $this->columna($contenido) => $contenido->id];
    }

    private function columna(Post|Comentario $contenido): string
    {
        return $contenido instanceof Post ? 'post_id' : 'comentario_id';
    }

    private function estado(Post|Comentario $contenido, bool $marcada): array
    {
        return ['marcada' => $marcada, 'utilidades_count' => Utilidad::where($this->columna($contenido), $contenido->id)->count()];
    }
}
