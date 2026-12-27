<?php

namespace App\Http\Controllers\Api\Foro;

use App\Http\Controllers\Controller;
use App\Http\Requests\RinconRequest;
use App\Models\Comentario;
use App\Models\Post;
use App\Models\User;
use App\Services\Foro\HiloPresenter;
use App\Services\Foro\RetratoService;
use App\Services\Foro\StickerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Ficha de estudiante: identidad, aportes destacados y personalización. */
class PerfilController extends Controller
{
    /** Objetos de campus disponibles para la ficha (los dibuja la app). */
    public const PIEZAS = ['calculadora', 'libreta', 'carne', 'lapiz', 'taza', 'vinilo'];

    public function __construct(private HiloPresenter $presenter, private RetratoService $retratos) {}

    public function show(Request $request, string $usuario): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->ficha($this->buscar($request, $usuario), $request->user())]);
    }

    public function hilos(Request $request, string $usuario): JsonResponse
    {
        $user = $this->buscar($request, $usuario);
        $pagina = $this->presenter->consulta(Post::where('posts.user_id', $user->id)->visiblePara($request->user()), $request->user())
            ->orderByDesc('posts.created_at')->orderByDesc('posts.id')->paginate(15);

        return response()->json(['success' => true, 'data' => $this->presenter->lista($pagina->getCollection(), $request->user()), 'meta' => ['siguiente' => $pagina->hasMorePages() ? $pagina->currentPage() + 1 : null]]);
    }

    public function respuestas(Request $request, string $usuario): JsonResponse
    {
        $user = $this->buscar($request, $usuario);
        $pagina = Comentario::where('user_id', $user->id)->whereIn('post_id', Post::query()->visiblePara($request->user())->select('posts.id'))
            ->with(['post:id,titulo,texto,descripcion,materia,es_pregunta,tipo'])->withCount('utilidades')
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(15);

        return response()->json(['success' => true, 'data' => $pagina->getCollection()->map(fn ($c) => $this->respuesta($c))->values(), 'meta' => ['siguiente' => $pagina->hasMorePages() ? $pagina->currentPage() + 1 : null]]);
    }

    public function update(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'bio' => 'sometimes|nullable|string|max:160',
            'intereses' => 'sometimes|array|max:8',
            'intereses.*' => 'string|min:2|max:80|distinct:ignore_case',
            'piezas' => 'sometimes|array|max:3',
            'piezas.*' => ['string', 'distinct', Rule::in(self::PIEZAS)],
            'oculta_carrera' => 'sometimes|boolean',
            'oculta_universidad' => 'sometimes|boolean',
        ]);
        if (isset($datos['intereses'])) {
            $datos['intereses'] = array_values(array_map('trim', $datos['intereses']));
        }
        $request->user()->forceFill($datos)->save();

        return response()->json(['success' => true, 'data' => $this->ficha($request->user()->fresh(), $request->user()), 'message' => 'Perfil actualizado']);
    }

    public function retrato(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'original' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:20480|dimensions:max_width=6000,max_height=6000',
            'recorte' => 'nullable|image|mimes:png,webp|max:20480|dimensions:max_width=4000,max_height=4000',
            'modo' => 'required|in:recorte,marco',
            'x' => 'required|numeric|between:-60,60',
            'y' => 'required|numeric|between:-60,60',
            'escala' => 'required|numeric|between:0.6,2.5',
        ]);
        $encuadre = ['modo' => $datos['modo'], 'x' => round($datos['x'], 1), 'y' => round($datos['y'], 1), 'escala' => round($datos['escala'], 2)];
        $user = $this->retratos->guardar($request->user(), $request->file('original'), $request->file('recorte'), $encuadre);

        return response()->json(['success' => true, 'data' => $this->ficha($user->fresh(), $user), 'message' => 'Foto actualizada']);
    }

    public function deshacerRetrato(Request $request): JsonResponse
    {
        $user = $this->retratos->deshacer($request->user());

        return response()->json(['success' => true, 'data' => $this->ficha($user->fresh(), $user), 'message' => 'Volvió tu foto original']);
    }

    /** Usar un retrato 2D en lugar de una foto. La foto deja de publicarse; la original queda para volver a ella. */
    public function avatar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'avatar' => 'required|integer|between:0,'.(RetratoService::AVATARES - 1),
            // Estos valores terminan en un SVG: ni claves desconocidas ni texto libre
            'rasgos' => ['nullable', 'array:'.implode(',', RetratoService::RASGOS)],
            'rasgos.*' => ['required', 'string', 'regex:/^(#[0-9a-f]{6}|[a-z0-9]{1,16})$/D'],
        ]);
        $user = $this->retratos->usarAvatar($request->user(), (int) $datos['avatar'], $datos['rasgos'] ?? null);

        return response()->json(['success' => true, 'data' => $this->ficha($user->fresh(), $user), 'message' => 'Avatar actualizado']);
    }

    /** Siempre el propio: quien visita un perfil puede mover los objetos en su pantalla, pero no se guarda. */
    public function rincon(RinconRequest $request): JsonResponse
    {
        $request->user()->forceFill(['rincon' => $request->rincon()])->save();

        return response()->json(['success' => true, 'data' => $this->ficha($request->user()->fresh(), $request->user()), 'message' => 'Rincón actualizado']);
    }

    private function buscar(Request $request, string $usuario): User
    {
        if ($usuario === 'me') {
            return $request->user();
        }

        return User::where('username', $usuario)->first()
            ?? (ctype_digit($usuario) ? User::find((int) $usuario) : null)
            ?? abort(404, 'No encontramos ese perfil.');
    }

    private function ficha(User $user, User $viewer): array
    {
        $propio = $user->id === $viewer->id;
        $user->load(['universidad', 'carrera'])->loadCount(['followers', 'following']);
        $user->loadCount(['posts' => fn ($q) => $q->visiblePara($viewer)]);

        return [
            ...$user->only(['id', 'name', 'username', 'imagen', 'imagen_url', 'insignia', 'bio', 'role']),
            'intereses' => $user->intereses ?? [],
            'piezas' => $user->piezas ?? [],
            'rincon' => StickerService::conDirecciones($user->rincon), // null: nunca lo editó y la app arma uno con sus piezas
            'retrato' => $user->retrato,
            'carrera' => $propio || ! $user->oculta_carrera ? $user->carrera?->only(['id', 'nombre']) : null,
            'universidad' => $propio || ! $user->oculta_universidad ? $user->universidad?->only(['id', 'nombre', 'siglas']) : null,
            'es_propio' => $propio,
            'siguiendo' => ! $propio && $user->followers()->where('follower_id', $viewer->id)->exists(),
            'te_sigue' => ! $propio && $viewer->followers()->where('follower_id', $user->id)->exists(),
            'conteos' => [
                'hilos' => $user->posts_count,
                'respuestas' => Comentario::where('user_id', $user->id)->whereIn('post_id', Post::query()->visiblePara($viewer)->select('posts.id'))->count(),
                'seguidores' => $user->followers_count,
                'siguiendo' => $user->following_count,
                'sirvio' => $this->presenter->marcasRecibidas($user->id),
            ],
            'destacados' => $this->destacados($user, $viewer),
            ...($propio ? [
                'email' => $user->email,
                'oculta_carrera' => $user->oculta_carrera,
                'oculta_universidad' => $user->oculta_universidad,
                'tiene_original' => $this->retratos->tieneOriginal($user),
            ] : []),
        ];
    }

    /** Hasta 4 aportes que de verdad le sirvieron a alguien. Sin marcas no hay destacados. */
    private function destacados(User $user, User $viewer): array
    {
        $visibles = Post::query()->visiblePara($viewer)->select('posts.id');
        $posts = Post::where('user_id', $user->id)->whereIn('posts.id', $visibles)->whereHas('utilidades')->withCount('utilidades')
            ->orderByDesc('utilidades_count')->orderByDesc('id')->limit(4)->get()
            ->map(fn ($p) => [
                'clase' => 'hilo', 'id' => $p->id, 'post_id' => $p->id, 'tipo' => $p->tipo, 'materia' => $p->materia,
                'titulo' => $p->titulo ?: Str::limit($p->texto ?: $p->descripcion ?: '', 90),
                'extracto' => $p->titulo ? Str::limit($p->texto ?: $p->descripcion ?: '', 120) : null,
                'imagen_mini_url' => $p->imagen_mini ? url('uploads/'.$p->imagen_mini) : null,
                'utilidades_count' => $p->utilidades_count,
            ]);
        $respuestas = Comentario::where('user_id', $user->id)->whereIn('post_id', $visibles)->whereHas('utilidades')->withCount('utilidades')
            ->with('post:id,titulo,texto,descripcion,materia')->orderByDesc('utilidades_count')->orderByDesc('id')->limit(4)->get()
            ->map(fn ($c) => [
                'clase' => 'respuesta', 'id' => $c->id, 'post_id' => $c->post_id, 'tipo' => 'texto', 'materia' => $c->post?->materia,
                'titulo' => $c->post?->titulo ?: Str::limit($c->post?->texto ?: '', 90),
                'extracto' => Str::limit((string) $c->comentario, 140), 'imagen_mini_url' => null,
                'utilidades_count' => $c->utilidades_count,
            ]);

        return $posts->concat($respuestas)->sortByDesc('utilidades_count')->take(4)->values()->all();
    }

    private function respuesta(Comentario $c): array
    {
        return [
            'id' => $c->id, 'comentario' => $c->comentario, 'created_at' => $c->created_at, 'utilidades_count' => $c->utilidades_count,
            'post' => ['id' => $c->post_id, 'titulo' => $c->post?->titulo ?: Str::limit($c->post?->texto ?: $c->post?->descripcion ?: 'Hilo', 90), 'materia' => $c->post?->materia],
        ];
    }
}
