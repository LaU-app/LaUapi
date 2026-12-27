<?php

namespace App\Http\Controllers\Api\Foro;

use App\Http\Controllers\Controller;
use App\Models\Guardado;
use App\Models\Post;
use App\Services\Foro\HiloPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Posts guardados. Son privados: no hay ruta para ver los de otra persona. */
class GuardadoController extends Controller
{
    public function index(Request $request, HiloPresenter $presenter): JsonResponse
    {
        $user = $request->user();
        $pagina = Guardado::where('user_id', $user->id)->whereIn('post_id', Post::query()->visiblePara($user)->select('posts.id'))
            ->latest()->orderByDesc('id')->paginate(15);
        $ids = $pagina->getCollection()->pluck('post_id')->all();
        $posts = $presenter->consulta(Post::query()->whereIn('posts.id', $ids), $user)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids, true))->values();

        return response()->json(['success' => true, 'data' => $presenter->lista($posts, $user), 'meta' => ['siguiente' => $pagina->hasMorePages() ? $pagina->currentPage() + 1 : null]]);
    }

    public function store(Request $request, Post $post): JsonResponse
    {
        abort_unless($post->canBeViewedBy($request->user()), 404, 'Esta publicación no está disponible.');
        Guardado::insertOrIgnore(['user_id' => $request->user()->id, 'post_id' => $post->id, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['success' => true, 'data' => ['guardado' => true]]);
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        Guardado::where('user_id', $request->user()->id)->where('post_id', $post->id)->delete();

        return response()->json(['success' => true, 'data' => ['guardado' => false]]);
    }
}
