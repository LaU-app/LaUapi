<?php

namespace App\Http\Controllers\Api\Foro;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\Foro\Feed\FeedService;
use App\Services\Foro\HiloPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    public function __construct(private FeedService $feed, private HiloPresenter $presenter) {}

    /** GET /feed?orden=para_vos|recientes&filtro=&materia=&cursor= */
    public function index(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'orden' => 'nullable|in:para_vos,recientes',
            'filtro' => 'nullable|in:preguntas,sin_respuesta,recursos,siguiendo',
            'materia' => 'nullable|string|max:80',
            'cursor' => 'nullable|string|max:120',
        ]);

        $pagina = $this->feed->pagina(
            $request->user('sanctum'),
            $datos['orden'] ?? 'recientes',
            $datos['cursor'] ?? null,
            ['filtro' => $datos['filtro'] ?? null, 'materia' => $datos['materia'] ?? null],
        );

        return response()->json(['success' => true, ...$pagina]);
    }

    /** GET /feed/novedades?desde=fecha|id : cuántos hilos nuevos hay, sin moverle la lectura a nadie */
    public function novedades(Request $request): JsonResponse
    {
        $datos = $request->validate(['desde' => 'required|string|max:60']);

        return response()->json(['success' => true, 'count' => $this->feed->novedades($request->user('sanctum'), $datos['desde'])]);
    }

    /** GET /foro/contexto : columna lateral de escritorio. Todo sale de hilos reales visibles para quien mira. */
    public function contexto(Request $request): JsonResponse
    {
        $viewer = $request->user('sanctum');
        $materias = $this->presenter->materias($viewer);
        $elegidas = collect($viewer?->intereses ?? []);

        $sinRespuesta = Post::query()->visiblePara($viewer)->where('posts.es_pregunta', true)->doesntHave('comentarios')
            ->when($viewer, fn ($q) => $q->where('posts.user_id', '!=', $viewer->id))
            ->where('posts.created_at', '>=', now()->subDays(14));
        $recursos = Post::query()->visiblePara($viewer)->where('posts.tipo', 'archivo');
        foreach ([$sinRespuesta, $recursos] as $consulta) {
            if ($elegidas->isNotEmpty()) {
                $consulta->orderByRaw('CASE WHEN posts.materia IN ('.$elegidas->map(fn () => '?')->implode(',').') THEN 0 ELSE 1 END', $elegidas->values()->all());
            }
        }
        $breve = fn ($consulta) => $this->presenter->consulta($consulta, $viewer)->orderByDesc('posts.created_at')->limit(3)->get()
            ->map(fn (Post $p) => $this->presenter->hilo($p))->all();

        return response()->json(['success' => true, 'data' => [
            'materias' => $materias,
            'sin_respuesta' => $breve($sinRespuesta),
            'recursos' => $breve($recursos),
        ]]);
    }
}
