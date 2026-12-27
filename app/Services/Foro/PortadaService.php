<?php

namespace App\Services\Foro;

use App\Models\Banner;
use App\Models\Comentario;
use App\Models\Post;
use App\Models\User;
use App\Models\Utilidad;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Portada del inicio: la conversación donde MÁS GENTE DISTINTA participa ahora, con los anuncios alrededor.
 *
 * Señales: respuestas, «Me sirve» (del hilo y de sus respuestas) y likes. Nunca mensajes privados.
 * Ventanas y pesos en config/foro.php.
 */
class PortadaService
{
    public function __construct(private HiloPresenter $presenter) {}

    /** @return array{data: array, cancion: ?array, meta: array{marca: string}} */
    public function para(User $viewer): array
    {
        [$vistos, $nuevos] = $this->anuncios($viewer)->partition('visto');
        $slides = $nuevos->concat(array_filter([$this->conversacion($viewer)]))->concat($vistos)->values()->all();
        $cancion = $this->cancion($viewer);

        return [
            'data' => $slides,
            'cancion' => $cancion,
            // Sale de lo que se muestra: si cambia cualquier cosa visible, cambia la marca
            'meta' => ['marca' => md5(json_encode([$slides, $cancion]))],
        ];
    }

    private function conversacion(User $viewer): ?array
    {
        foreach (config('foro.portada.ventanas') as $ventana => $horas) {
            $desde = now()->subHours($horas);
            if ($elegida = $this->masConversada($viewer, $desde)) {
                [$postId, $participantes] = $elegida;
                $hilo = $this->presentar(Post::whereKey($postId), $viewer);

                return $hilo ? [
                    'clase' => 'hilo',
                    'hilo' => $hilo,
                    'voces' => $this->voces($postId),
                    'personas' => $this->personas($postId, $participantes),
                    'conteos' => [
                        'personas' => $participantes->count(),
                        'respuestas' => Comentario::where('post_id', $postId)->where('created_at', '>=', $desde)->count(),
                        'sirvio' => Utilidad::where('created_at', '>=', $desde)->where(fn ($q) => $q->where('post_id', $postId)
                            ->orWhereIn('comentario_id', fn ($s) => $s->select('id')->from('comentarios')->where('post_id', $postId)))->count(),
                    ],
                    'ventana' => $ventana,
                ] : null;
            }
        }

        return null;
    }

    /** @return array{0: int, 1: Collection}|null id del hilo y sus participantes, los más recientes primero */
    private function masConversada(User $viewer, Carbon $desde): ?array
    {
        $cfg = config('foro.portada');
        // Una fila por acción de alguien que no es quien publicó, solo en hilos que esta persona puede ver
        $acciones = fn () => Post::query()->visiblePara($viewer)->toBase()
            ->joinSub($this->actividad($desde), 'a', 'a.post_id', '=', 'posts.id')
            ->whereColumn('a.user_id', '!=', 'posts.user_id');

        // La base descarta casi todo: el puntaje fino solo se calcula para los hilos con más gente
        $candidatos = $acciones()->select('posts.id')->groupBy('posts.id')
            ->havingRaw('count(distinct a.user_id) >= ?', [$cfg['minimo_personas']])
            ->orderByRaw('count(distinct a.user_id) desc, max(a.fecha) desc')
            ->limit($cfg['candidatos'])->pluck('posts.id');
        if ($candidatos->isEmpty()) {
            return null;
        }

        $ahora = now()->getTimestamp();
        // Cada persona vale 1; repetirse suma poquito y con tope, para que nadie llene la portada escribiendo mucho
        $puntaje = fn (Collection $personas) => $personas->sum(fn ($p) => (1 + $cfg['peso_repetida'] * min($p->veces - 1, $cfg['repetidas_max']))
            * 0.5 ** (max(0, $ahora - strtotime($p->ultima)) / 3600 / $cfg['vida_media_horas']));

        $mejor = $acciones()->whereIn('posts.id', $candidatos)->groupBy('posts.id', 'a.user_id')
            ->select(['posts.id as post_id', 'a.user_id'])->selectRaw('count(*) as veces, max(a.fecha) as ultima')->get()
            ->groupBy('post_id')
            ->map(fn ($personas, $id) => ['orden' => [$puntaje($personas), $personas->count(), $personas->max('ultima'), $id], 'personas' => $personas])
            ->sort(fn ($a, $b) => $b['orden'] <=> $a['orden'])->first();

        return [(int) $mejor['orden'][3], $mejor['personas']->sortByDesc(fn ($p) => [$p->ultima, $p->user_id])->values()];
    }

    private function actividad(Carbon $desde): Builder
    {
        $de = fn (string $tabla) => DB::table($tabla)->where("{$tabla}.created_at", '>=', $desde);

        return $de('comentarios')->select(['post_id', 'user_id', 'created_at as fecha'])
            ->unionAll($de('likes')->select(['post_id', 'user_id', 'created_at']))
            ->unionAll($de('utilidades')->whereNotNull('post_id')->select(['post_id', 'user_id', 'created_at']))
            ->unionAll($de('utilidades')->join('comentarios', 'comentarios.id', '=', 'utilidades.comentario_id')
                ->select(['comentarios.post_id', 'utilidades.user_id', 'utilidades.created_at']));
    }

    /** La respuesta que más sirvió y después la última de cada persona, de la más nueva a la más vieja. */
    private function voces(int $postId): array
    {
        $cuantas = config('foro.portada.voces');
        $conTexto = fn () => Comentario::where('post_id', $postId)->whereNotNull('comentario')->where('comentario', '!=', '')
            ->where('created_at', '>=', now()->subHours(max(config('foro.portada.ventanas'))));
        $completas = fn ($q) => $q->withCount('utilidades')->with(HiloPresenter::USUARIO_PUBLICO);

        $mejor = $completas($conTexto())->has('utilidades')->orderByDesc('utilidades_count')->orderByDesc('id')->first();
        $ultimas = $conTexto()->groupBy('user_id')->selectRaw('max(id) as ultima')->orderByDesc('ultima')->limit($cuantas)->pluck('ultima');

        return collect([$mejor])->filter()
            ->concat($completas(Comentario::whereIn('id', $ultimas))->orderByDesc('created_at')->orderByDesc('id')->get())
            ->unique('user_id')->take($cuantas)
            ->map(fn (Comentario $c) => $c->only(['id', 'comentario', 'created_at', 'utilidades_count', 'user']))
            ->values()->all();
    }

    /** Caras de quienes participaron a la vista de todos: respuestas y likes. Quién marcó «Me sirve» solo se cuenta. */
    private function personas(int $postId, Collection $participantes): array
    {
        $aLaVista = DB::table('comentarios')->where('post_id', $postId)->select('user_id')
            ->union(DB::table('likes')->where('post_id', $postId)->select('user_id'))->pluck('user_id');
        $ids = $participantes->whereIn('user_id', $aLaVista)->take(config('foro.portada.personas'))->pluck('user_id');
        $usuarios = User::whereIn('id', $ids)->get(explode(',', Str::after(HiloPresenter::USUARIO_PUBLICO, ':')))->keyBy('id');

        return $ids->map(fn ($id) => $usuarios->get($id))->filter()->values()->all();
    }

    /** Lo que todavía no vio va primero, también para entrar en el cupo. */
    private function anuncios(User $viewer): Collection
    {
        return Banner::active()
            ->where(fn ($q) => $q->whereNull('universidad_id')->orWhere('universidad_id', $viewer->universidad_id))
            ->withExists(['viewedByUsers as visto' => fn ($q) => $q->where('banner_user_views.user_id', $viewer->id)])
            ->reorder('visto')->orderByDesc('created_at')->orderByDesc('id')
            ->limit(config('foro.portada.anuncios'))->get()->toBase()
            ->map(fn (Banner $b) => [
                'clase' => 'anuncio', 'id' => $b->id, 'titulo' => $b->title, 'contenido' => $b->content, 'tipo' => $b->type,
                'imagen_url' => $b->image_url, 'accion_texto' => $b->action_text, 'accion_url' => $b->action_url,
                'visto' => (bool) $b->visto, 'desde' => $b->created_at,
            ]);
    }

    /** Lo último que compartió otra persona, solo si trae carátula. */
    private function cancion(User $viewer): ?array
    {
        return $this->presentar(Post::where('posts.tipo', 'musica')->where('posts.user_id', '!=', $viewer->id)
            ->whereNotNull('posts.itunes_artwork_url')->where('posts.itunes_artwork_url', '!=', '')
            ->where('posts.created_at', '>=', now()->subDays(config('foro.portada.dias_cancion')))
            ->orderByDesc('posts.created_at')->orderByDesc('posts.id')->limit(1), $viewer);
    }

    /** Igual que en /feed. Vuelve a pasar por la regla de visibilidad. */
    private function presentar($consulta, User $viewer): ?array
    {
        return $this->presenter->lista($this->presenter->consulta($consulta->visiblePara($viewer), $viewer)->get(), $viewer)[0] ?? null;
    }
}
