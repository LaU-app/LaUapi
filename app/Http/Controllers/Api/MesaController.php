<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MesaRequest;
use App\Models\Mesa;
use App\Models\User;
use App\Services\Amistades;
use App\Services\Mesas\FotoDeMesa;
use App\Services\Mesas\MesaService;
use App\Services\NotificationService;
use App\Services\StudyRealtime;
use App\Support\TextoPlano;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Estudiar con amigos. El código de la mesa es la invitación: quien lo tiene puede sentarse. */
class MesaController extends Controller
{
    public function __construct(private MesaService $mesas, private FotoDeMesa $foto) {}

    public function index(Request $request): JsonResponse
    {
        $mia = $this->mesas->actual($request->user());

        return $this->responder(['mia' => $mia ? $this->foto->completa($mia) : null, 'amigos' => $this->mesas->deAmistades($request->user())->map(fn (Mesa $m) => $this->foto->resumen($m))->all()]);
    }

    public function store(MesaRequest $request): JsonResponse
    {
        return $this->mesa($this->mesas->abrir($request->user(), $request->validated()), 201);
    }

    public function show(Mesa $mesa): JsonResponse
    {
        return $this->mesa($mesa);
    }

    public function update(MesaRequest $request, Mesa $mesa): JsonResponse
    {
        $this->soloAnfitrion($request, $mesa);
        $this->mesas->ajustar($mesa, $request->user(), $request->validated());

        return $this->mesa($mesa);
    }

    public function sentarse(Request $request, Mesa $mesa): JsonResponse
    {
        $tema = $request->validate(['tema' => 'nullable|string|max:40'])['tema'] ?? null;
        $this->mesas->sentar($mesa, $request->user(), $tema === null ? null : TextoPlano::limpiar($tema));

        return $this->mesa($mesa);
    }

    public function levantarse(Request $request, Mesa $mesa): JsonResponse
    {
        $this->mesas->levantar($mesa, $request->user());

        return $this->responder(null);
    }

    public function arrancar(Request $request, Mesa $mesa): JsonResponse
    {
        $this->soloAnfitrion($request, $mesa);
        $this->mesas->arrancar($mesa, $request->user());

        return $this->mesa($mesa);
    }

    public function detener(Request $request, Mesa $mesa): JsonResponse
    {
        $this->soloAnfitrion($request, $mesa);
        $this->mesas->detener($mesa, $request->user());

        return $this->mesa($mesa);
    }

    public function pausa(Request $request, Mesa $mesa): JsonResponse
    {
        $this->mesas->pausar($mesa, $request->user(), $request->validate(['pausa' => 'required|boolean'])['pausa']);

        return $this->mesa($mesa);
    }

    public function latido(Request $request, Mesa $mesa): JsonResponse
    {
        $this->mesas->latir($mesa, $request->user());

        return $this->mesa($mesa);
    }

    public function gesto(Request $request, Mesa $mesa): JsonResponse
    {
        $datos = $request->validate(['tipo' => ['required', Rule::in([...config('mesas.gestos'), ...config('mesas.frases')])], 'para' => 'nullable|integer']);
        $this->mesas->gesto($mesa, $request->user(), $datos['tipo'], $datos['para'] ?? null);

        return $this->responder(null);
    }

    /** A quién se puede invitar: quienes se siguen mutuamente con vos y no están ya en la mesa. */
    public function amigos(Request $request, Mesa $mesa, Amistades $amistades): JsonResponse
    {
        $this->mesas->lugar($mesa, $request->user());
        $busca = $request->validate(['q' => 'nullable|string|max:60'])['q'] ?? '';
        $lista = $amistades->de($request->user())->whereNotIn('users.id', $mesa->sentados()->select('user_id'))
            ->when($busca !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.addcslashes($busca, '%_\\').'%')->orWhere('username', 'like', '%'.addcslashes($busca, '%_\\').'%')))
            ->orderBy('name')->limit(40)->get(['id', 'name', 'username', 'imagen', 'retrato']);

        return $this->responder($lista->map(fn (User $u) => $u->only(['id', 'name', 'username', 'imagen_url', 'retrato']))->all());
    }

    public function invitar(Request $request, Mesa $mesa, Amistades $amistades, NotificationService $avisos, StudyRealtime $canal): JsonResponse
    {
        $this->mesas->lugar($mesa, $request->user());
        $ids = $request->validate(['personas' => 'required|array|min:1|max:'.config('mesas.invitaciones_por_vez'), 'personas.*' => 'integer|distinct'])['personas'];
        $invitados = $amistades->de($request->user())->whereIn('users.id', $ids)->get();
        foreach ($invitados as $persona) {
            $avisos->createMesaNotification($request->user(), $persona, $mesa);
            $canal->notify($persona, ['mesas']);
        }

        return $this->responder(['invitados' => $invitados->pluck('id')->all()]);
    }

    private function soloAnfitrion(Request $request, Mesa $mesa): void
    {
        abort_unless($mesa->esDe($request->user()), 403, 'Eso lo decide quien abrió la mesa.');
    }

    private function mesa(Mesa $mesa, int $estado = 200): JsonResponse
    {
        return $this->responder($this->foto->completa($mesa->refresh()), $estado);
    }

    private function responder(mixed $datos, int $estado = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $datos, 'server_now' => now()->toISOString()], $estado)->header('Cache-Control', 'private, no-store');
    }
}
