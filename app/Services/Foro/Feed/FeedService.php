<?php

namespace App\Services\Foro\Feed;

use App\Models\Post;
use App\Models\User;
use App\Services\Foro\HiloPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * Páginas estables del foro.
 *
 * - Recientes: cursor por (created_at, id). Publicar o borrar no repite ni salta hilos.
 * - Para vos: el orden se calcula una vez y se guarda como instantánea; las páginas solo la recorren.
 *   Si la estrategia o la caché fallan, o la persona no tiene historial, responde el feed reciente.
 */
class FeedService
{
    public function __construct(private EstrategiaFeed $estrategia, private HiloPresenter $presenter) {}

    public function pagina(?User $viewer, string $orden, ?string $cursor, array $filtros = []): array
    {
        $sinFiltros = array_filter($filtros) === [];
        if ($orden === 'para_vos' && $viewer && $sinFiltros && ($cursor === null || str_starts_with($cursor, 'pv:'))) {
            $pagina = $this->paraVos($viewer, $cursor);
            if (is_array($pagina)) {
                return $pagina;
            }

            return $this->recientes($viewer, null, $filtros, $pagina);
        }

        return $this->recientes($viewer, $cursor, $filtros);
    }

    /** Cuántos hilos visibles de otras personas aparecieron después de la marca (fecha|id). */
    public function novedades(?User $viewer, string $marca): int
    {
        [$fecha, $id] = $this->leerMarca($marca);
        if (! $fecha) {
            return 0;
        }

        return Post::query()->visiblePara($viewer)
            ->when($viewer, fn ($q) => $q->where('posts.user_id', '!=', $viewer->id))
            ->where(fn ($q) => $q->where('posts.created_at', '>', $fecha)
                ->orWhere(fn ($q) => $q->where('posts.created_at', $fecha)->where('posts.id', '>', $id)))
            ->limit(100)->count();
    }

    /** @return array|string página, o el motivo por el que se usa el feed reciente */
    private function paraVos(User $viewer, ?string $cursor): array|string
    {
        $porPagina = config('foro.por_pagina');
        try {
            if ($cursor === null) {
                $orden = $this->estrategia->ordenar(Post::query()->visiblePara($viewer), $viewer);
                if ($orden === null) {
                    return 'sin_historial';
                }
                $token = (string) Str::ulid();
                $desde = 0;
                Cache::put($this->llave($viewer, $token), $orden, now()->addMinutes(config('foro.minutos_instantanea')));
            } else {
                [, $token, $desde] = [...explode(':', $cursor), 0, 0];
                $desde = max(0, (int) $desde);
                $orden = Cache::get($this->llave($viewer, $token));
                if (! is_array($orden)) {
                    return ['data' => [], 'meta' => ['estrategia' => 'para_vos', 'vencido' => true, 'siguiente' => null, 'marca' => null]];
                }
            }
        } catch (Throwable $e) {
            report($e);

            return 'respaldo';
        }

        $ids = array_slice(array_keys($orden), $desde, $porPagina);
        // Se vuelve a filtrar por permisos: algo pudo cambiar desde que se guardó la instantánea.
        $posts = $this->presenter->consulta(Post::query()->visiblePara($viewer), $viewer)->whereIn('posts.id', $ids)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids, true))->values();
        $fin = $desde + $porPagina;

        return [
            'data' => $this->presenter->lista($posts, $viewer, $orden),
            'meta' => [
                'estrategia' => 'para_vos', 'heuristica' => true, 'razon' => null, 'vencido' => false,
                'siguiente' => $fin < count($orden) ? "pv:{$token}:{$fin}" : null,
                'marca' => $cursor === null ? $this->marcaActual($viewer) : null,
            ],
        ];
    }

    private function recientes(?User $viewer, ?string $cursor, array $filtros, ?string $razon = null): array
    {
        $porPagina = config('foro.por_pagina');
        $consulta = $this->filtrar(Post::query()->visiblePara($viewer), $viewer, $filtros);
        [$fecha, $id] = $this->leerMarca($cursor ? Str::after($cursor, 'r:') : '');
        if ($fecha) {
            $consulta->where(fn ($q) => $q->where('posts.created_at', '<', $fecha)
                ->orWhere(fn ($q) => $q->where('posts.created_at', $fecha)->where('posts.id', '<', $id)));
        }

        $posts = $this->presenter->consulta($consulta, $viewer)
            ->orderByDesc('posts.created_at')->orderByDesc('posts.id')->limit($porPagina + 1)->get();
        $hayMas = $posts->count() > $porPagina;
        $posts = $posts->take($porPagina);
        $ultimo = $posts->last();

        return [
            'data' => $this->presenter->lista($posts, $viewer),
            'meta' => [
                'estrategia' => 'recientes', 'heuristica' => false, 'razon' => $razon, 'vencido' => false,
                'siguiente' => $hayMas ? 'r:'.$this->marca($ultimo) : null,
                'marca' => $cursor === null ? $this->marcaActual($viewer) : null,
            ],
        ];
    }

    private function filtrar(Builder $q, ?User $viewer, array $f): Builder
    {
        return $q
            ->when(($f['filtro'] ?? null) === 'preguntas', fn ($q) => $q->where('posts.es_pregunta', true))
            ->when(($f['filtro'] ?? null) === 'sin_respuesta', fn ($q) => $q->where('posts.es_pregunta', true)->doesntHave('comentarios'))
            ->when(($f['filtro'] ?? null) === 'recursos', fn ($q) => $q->whereIn('posts.tipo', ['archivo', 'imagen']))
            ->when(($f['filtro'] ?? null) === 'siguiendo' && $viewer, fn ($q) => $q->whereIn('posts.user_id', fn ($s) => $s->select('user_id')->from('followers')->where('follower_id', $viewer->id)))
            ->when($f['materia'] ?? null, fn ($q, $materia) => $q->where('posts.materia', $materia));
    }

    private function marcaActual(?User $viewer): string
    {
        $ultimo = Post::query()->visiblePara($viewer)->orderByDesc('posts.created_at')->orderByDesc('posts.id')->first(['posts.id', 'posts.created_at']);

        return $ultimo ? $this->marca($ultimo) : now()->format('Y-m-d H:i:s').'|0';
    }

    private function marca(Post $post): string
    {
        return $post->created_at->format('Y-m-d H:i:s').'|'.$post->id;
    }

    /** @return array{0: ?string, 1: int} */
    private function leerMarca(string $marca): array
    {
        if (! preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\|(\d+)$/', $marca, $m)) {
            return [null, 0];
        }

        return [Carbon::parse($m[1])->format('Y-m-d H:i:s'), (int) $m[2]];
    }

    private function llave(User $viewer, string $token): string
    {
        return "foro:para_vos:{$viewer->id}:{$token}";
    }
}
