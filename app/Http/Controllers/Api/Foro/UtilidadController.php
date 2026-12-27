<?php

namespace App\Http\Controllers\Api\Foro;

use App\Http\Controllers\Controller;
use App\Models\Comentario;
use App\Models\Post;
use App\Services\Foro\UtilidadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** "Me sirve": PUT marca y DELETE quita. Repetir cualquiera de las dos deja el mismo resultado. */
class UtilidadController extends Controller
{
    public function __construct(private UtilidadService $utilidad) {}

    public function marcarPost(Request $request, Post $post): JsonResponse
    {
        return $this->marcar($request, $post, $post);
    }

    public function quitarPost(Request $request, Post $post): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->utilidad->quitar($request->user(), $post)]);
    }

    public function marcarComentario(Request $request, Comentario $comentario): JsonResponse
    {
        return $this->marcar($request, $comentario, $comentario->post);
    }

    public function quitarComentario(Request $request, Comentario $comentario): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->utilidad->quitar($request->user(), $comentario)]);
    }

    private function marcar(Request $request, Post|Comentario $contenido, ?Post $hilo): JsonResponse
    {
        abort_unless($hilo?->canBeViewedBy($request->user()), 404, 'Esta publicación no está disponible.');
        abort_if($contenido->user_id === $request->user()->id, 422, 'No podés marcar tu propio aporte.');

        return response()->json(['success' => true, 'data' => $this->utilidad->marcar($request->user(), $contenido)]);
    }
}
