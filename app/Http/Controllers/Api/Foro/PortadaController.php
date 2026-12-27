<?php

namespace App\Http\Controllers\Api\Foro;

use App\Http\Controllers\Controller;
use App\Services\Foro\PortadaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortadaController extends Controller
{
    /** GET /foro/portada : la conversación del momento, los anuncios vigentes y una canción */
    public function __invoke(Request $request, PortadaService $portada): JsonResponse
    {
        return response()->json(['success' => true, ...$portada->para($request->user())]);
    }
}
