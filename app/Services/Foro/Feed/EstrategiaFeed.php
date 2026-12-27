<?php

namespace App\Services\Foro\Feed;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Ordena posts YA filtrados por visibilidad. Una estrategia nunca decide permisos. */
interface EstrategiaFeed
{
    /**
     * @param  Builder<\App\Models\Post>  $visibles
     * @return array<int, array{tipo: string, texto: string}|null>|null
     *                                                                  id de post => motivo comprobable (o null), en orden.
     *                                                                  Devuelve null si no hay señales de esta persona: se usa el feed reciente.
     */
    public function ordenar(Builder $visibles, User $viewer): ?array;
}
