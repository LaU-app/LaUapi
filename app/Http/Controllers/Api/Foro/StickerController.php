<?php

namespace App\Http\Controllers\Api\Foro;

use App\Http\Controllers\Controller;
use App\Models\Sticker;
use App\Services\Foro\GiphyStickers;
use App\Services\Foro\StickerService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Stickers para decorar el perfil: los propios, los más puestos en LaU y, si hay clave, los de GIPHY. */
class StickerController extends Controller
{
    public function __construct(private StickerService $stickers, private GiphyStickers $giphy) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [
            'mios' => $this->stickers->mios($request->user()),
            'tope' => StickerService::MAX_POR_PERSONA,
            'mas_usados' => $this->stickers->masUsados(),
            'giphy' => $this->giphy->disponible(),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['imagen' => 'required|image|mimes:png,webp|max:4096|dimensions:min_width=48,min_height=48,max_width=1200,max_height=1200']);
        abort_if(Sticker::where('user_id', $request->user()->id)->count() >= StickerService::MAX_POR_PERSONA, 422, 'Ya tenés '.StickerService::MAX_POR_PERSONA.' stickers. Borrá uno para hacer otro.');

        return response()->json(['success' => true, 'data' => $this->stickers->crear($request->user(), $request->file('imagen')), 'message' => 'Sticker guardado'], 201);
    }

    public function destroy(Request $request, string $clave): JsonResponse
    {
        $this->stickers->borrar($request->user(), $clave);

        return response()->json(['success' => true, 'message' => 'Sticker borrado']);
    }

    public function giphy(Request $request): JsonResponse
    {
        $busca = $request->validate(['q' => 'nullable|string|max:40'])['q'] ?? '';
        try {
            return response()->json(['success' => true, 'data' => $this->giphy->buscar($busca)]);
        } catch (ConnectionException|RequestException $e) {
            report($e instanceof RequestException ? new \RuntimeException("GIPHY respondió {$e->response->status()}") : new \RuntimeException('GIPHY no respondió')); // el original trae la clave en la dirección

            return response()->json(['success' => false, 'message' => 'GIPHY no respondió. Probá de nuevo en un rato.'], 502);
        }
    }
}
