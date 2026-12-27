<?php

namespace App\Services\Foro;

use App\Models\Comentario;
use App\Models\Post;
use App\Models\User;
use App\Models\Utilidad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Arma los hilos que ve la app: conteos en la consulta, sin N+1 y sin datos privados de otras personas. */
class HiloPresenter
{
    public const USUARIO_PUBLICO = 'user:id,name,username,imagen,insignia,retrato';

    public function consulta(Builder $q, ?User $viewer): Builder
    {
        $uid = $viewer?->id ?? 0;

        return $q->select('posts.*')
            ->with(self::USUARIO_PUBLICO)
            ->withCount(['comentarios', 'likes', 'utilidades'])
            ->withExists([
                'likes as user_has_liked' => fn ($q) => $q->where('user_id', $uid),
                'utilidades as user_marco_util' => fn ($q) => $q->where('user_id', $uid),
                'guardados as user_guardo' => fn ($q) => $q->where('user_id', $uid),
            ]);
    }

    /** @param  array<int, ?array>  $motivos */
    public function lista(Collection $posts, ?User $viewer, array $motivos = []): array
    {
        $destacadas = $this->respuestasDestacadas($posts->where('es_pregunta', true)->pluck('id'));

        return $posts->map(fn (Post $p) => [
            ...$this->hilo($p),
            'motivo' => $motivos[$p->id] ?? null,
            'respuesta_destacada' => $destacadas[$p->id] ?? null,
        ])->values()->all();
    }

    public function hilo(Post $p): array
    {
        $datos = $p->only([
            'id', 'user_id', 'tipo', 'titulo', 'descripcion', 'texto', 'materia', 'es_pregunta', 'visibility', 'created_at', 'updated_at',
            'comentarios_count', 'likes_count', 'utilidades_count',
        ]);
        if ($p->tipo === 'musica') {
            $datos += $p->only([
                'itunes_track_id', 'itunes_track_name', 'itunes_artist_name', 'itunes_collection_name', 'itunes_artwork_url',
                'itunes_preview_url', 'itunes_track_view_url', 'itunes_track_time_millis', 'itunes_primary_genre_name', 'spotify_web_url', 'apple_music_url',
            ]);
        }

        return $datos + [
            'user_has_liked' => (bool) $p->user_has_liked,
            'user_marco_util' => (bool) $p->user_marco_util,
            'user_guardo' => (bool) $p->user_guardo,
            'imagen_url' => $p->imagen ? url('uploads/'.$p->imagen) : null,
            'imagen_mini_url' => $p->imagen_mini ? url('uploads/'.$p->imagen_mini) : null,
            'archivo' => $p->archivo,
            'archivo_url' => $p->archivo ? url('files/'.rawurlencode($p->archivo)) : null,
            'user' => $p->user,
        ];
    }

    /**
     * La respuesta que más ha servido en cada pregunta (mínimo una marca).
     *
     * @return array<int, array>
     */
    private function respuestasDestacadas(Collection $postIds): array
    {
        if ($postIds->isEmpty()) {
            return [];
        }

        return Comentario::query()->whereIn('post_id', $postIds)->whereNotNull('comentario')
            ->whereHas('utilidades')->withCount('utilidades')->with(self::USUARIO_PUBLICO)
            ->orderByDesc('utilidades_count')->orderBy('id')->get()
            ->unique('post_id')
            ->mapWithKeys(fn ($c) => [$c->post_id => [
                'id' => $c->id, 'comentario' => $c->comentario, 'utilidades_count' => $c->utilidades_count, 'user' => $c->user,
            ]])->all();
    }

    /**
     * Árbol completo de respuestas con UNA consulta (antes cada nivel disparaba la suya).
     * Conserva la forma anterior: raíces recientes primero y `children` en orden cronológico.
     */
    public function arbol(Post $post, ?User $viewer): Collection
    {
        $uid = $viewer?->id ?? 0;
        $todos = $post->comentarios()->with(self::USUARIO_PUBLICO)->withCount('utilidades')
            ->withExists(['utilidades as user_marco_util' => fn ($q) => $q->where('user_id', $uid)])
            ->orderBy('created_at')->orderBy('id')->get();
        $porPadre = $todos->groupBy(fn ($c) => $c->parent_id ?? 0);
        $ids = $todos->pluck('id')->flip();
        $todos->each(function (Comentario $c) use ($porPadre) {
            $c->setRelation('children', $porPadre->get($c->id, new \Illuminate\Database\Eloquent\Collection)->values());
            $c->user_marco_util = (bool) $c->user_marco_util;
            $c->time_ago = $c->compact_time;
        });

        return $todos->filter(fn ($c) => $c->parent_id === null || ! $ids->has($c->parent_id))->sortByDesc(fn ($c) => [$c->created_at, $c->id])->values();
    }

    /** Materias con hilos visibles recientes, para filtros y sugerencias. */
    public function materias(?User $viewer, int $limite = 12): Collection
    {
        return Post::query()->visiblePara($viewer)->whereNotNull('posts.materia')->where('posts.created_at', '>=', now()->subDays(120))
            ->select('posts.materia', DB::raw('count(*) as hilos'))->groupBy('posts.materia')
            ->orderByDesc('hilos')->orderBy('posts.materia')->limit($limite)->get()
            ->map(fn ($f) => ['nombre' => $f->materia, 'hilos' => (int) $f->hilos]);
    }

    public function marcasRecibidas(int $userId): int
    {
        return Utilidad::whereIn('post_id', fn ($q) => $q->select('id')->from('posts')->where('user_id', $userId))->count()
            + Utilidad::whereIn('comentario_id', fn ($q) => $q->select('id')->from('comentarios')->where('user_id', $userId))->count();
    }
}
