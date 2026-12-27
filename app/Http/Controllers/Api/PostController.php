<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\Post;
use App\Models\User;
use App\Jobs\ProcessMentionsJob;
use App\Services\Foro\HiloPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

/**
 * Controlador de Posts para la API de LaU app
 * Maneja todas las operaciones CRUD de posts (crear, leer, actualizar, eliminar)
 * Soporta posts de imagen y música con sus respectivos metadatos
 */
class PostController extends Controller
{
    /** Columnas de posts donde busca search() (además del nombre y @usuario del autor) */
    private const SEARCHABLE_POST_COLUMNS = [
        'materia',
        'texto',
        'titulo',
        'descripcion',
        'itunes_track_name',
        'itunes_artist_name',
    ];

    /** De quien comenta viajan solo sus datos públicos */
    private const RELACIONES_FEED = ['user', 'comentarios.user:id,name,username,imagen,insignia,retrato', 'likes'];

    /** Máximo de palabras que se toman del término, para acotar la consulta */
    private const SEARCH_MAX_WORDS = 6;

    /**
     * Obtiene todos los posts para el feed de la API
     */
    public function index(Request $request)
    {
        try {
            // La ruta es pública, pero con token se respeta lo que esa persona puede ver
            $posts = Post::with(self::RELACIONES_FEED)
                ->visiblePara($request->user('sanctum'))
                ->withCount(['comentarios', 'likes'])
                ->latest()->orderByDesc('posts.id')
                ->paginate(20);

            $posts->getCollection()->transform(fn ($post) => $this->formatFeedPost($post));

            return response()->json([
                'success' => true,
                'data' => $posts
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener posts',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function filtropost(Request $request){
        $universidad = $request->universidad;
        $carrera = $request->carrera;

        try {
            // Construir el query base
            $query = Post::with(self::RELACIONES_FEED)
                ->visiblePara($request->user('sanctum'))
                ->withCount(['comentarios', 'likes']);

            // Aplicar filtros solo si no están vacíos
            if (!empty($universidad) || !empty($carrera)) {
                $query->whereHas('user', function ($q) use ($universidad, $carrera) {
                    if (!empty($universidad)) {
                        $q->where('universidad_id', $universidad)->where('oculta_universidad', false);
                    }
                    if (!empty($carrera)) {
                        $q->where('carrera_id', $carrera)->where('oculta_carrera', false);
                    }
                });
            }

            $posts = $query->latest()->orderByDesc('posts.id')->paginate(20);

            $posts->getCollection()->transform(fn ($post) => $this->formatFeedPost($post));

            return response()->json([
                'success' => true,
                'data' => $posts
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener posts',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Busca posts por texto y/o por la universidad y carrera del autor.
     *
     * - q: palabras a buscar; cada una debe aparecer en el contenido, título,
     *   descripción, canción, nombre o @usuario del autor. La collation de MySQL
     *   (utf8mb4_unicode_ci) hace que no distinga tildes ni mayúsculas.
     * - universidad / carrera: ids del perfil del autor.
     *
     * Solo devuelve lo que quien pregunta puede ver: sin sesión, los posts
     * públicos; con sesión, además los suyos y los "solo seguidores" de las
     * personas que sigue.
     */
    public function search(Request $request)
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:100',
            'universidad' => 'nullable|integer',
            'carrera' => 'nullable|integer',
        ]);

        $words = collect(preg_split('/\s+/u', trim($validated['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->unique()
            ->take(self::SEARCH_MAX_WORDS);
        $universidad = $validated['universidad'] ?? null;
        $carrera = $validated['carrera'] ?? null;

        if ($words->isEmpty() && !$universidad && !$carrera) {
            return response()->json([
                'success' => false,
                'message' => 'Escribe algo para buscar o elige una universidad o carrera.',
            ], 422);
        }

        try {
            // La ruta es pública, pero si viene el token se usa para la visibilidad
            $viewer = $request->user('sanctum');

            $query = Post::with(self::RELACIONES_FEED)
                ->withCount(['comentarios', 'likes', 'utilidades'])
                ->withExists([
                    'utilidades as user_marco_util' => fn ($q) => $q->where('user_id', $viewer?->id ?? 0),
                    'guardados as user_guardo' => fn ($q) => $q->where('user_id', $viewer?->id ?? 0),
                ])
                ->visiblePara($viewer);

            foreach ($words as $word) {
                $pattern = '%' . $this->escapeLike($word) . '%';

                $query->where(function ($match) use ($pattern) {
                    foreach (self::SEARCHABLE_POST_COLUMNS as $column) {
                        $match->orWhereRaw("posts.{$column} LIKE ? ESCAPE '!'", [$pattern]);
                    }
                    $match->orWhereHas('user', function ($author) use ($pattern) {
                        $author->whereRaw("users.name LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereRaw("users.username LIKE ? ESCAPE '!'", [$pattern]);
                    });
                });
            }

            if ($universidad || $carrera) {
                $query->whereHas('user', function ($author) use ($universidad, $carrera) {
                    if ($universidad) {
                        $author->where('universidad_id', $universidad)->where('oculta_universidad', false);
                    }
                    if ($carrera) {
                        $author->where('carrera_id', $carrera)->where('oculta_carrera', false);
                    }
                });
            }

            // El id desempata posts creados en el mismo segundo para que las páginas no se repitan
            $posts = $query->latest()->orderByDesc('posts.id')->paginate(20)->withQueryString();

            $posts->getCollection()->transform(fn ($post) => $this->formatFeedPost($post));

            return response()->json([
                'success' => true,
                'data' => $posts
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Error al buscar publicaciones',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Crea un nuevo post
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'descripcion' => 'nullable|string|max:500',
                'materia' => 'nullable|string|max:80',
                'visibility' => 'nullable|in:public,followers',
                'visibilidad' => 'nullable|string|max:20', // nombre que usan las versiones anteriores de la app
                'client_uuid' => 'nullable|uuid',
                'tipo' => 'required|in:imagen,musica,texto,archivo',
                'imagen' => 'required_if:tipo,imagen|image|max:20480',
                'archivo' => 'nullable|mimes:pdf,doc,docx,zip|max:5120',
                // Campos legacy
                'artista' => 'nullable|string|max:255',
                'titulo' => 'nullable|string|max:255',
                'album' => 'nullable|string|max:255',
                'texto' => 'nullable|string|max:5000',
                // Campos iTunes
                'music_source' => 'nullable|string|max:50',
                'itunes_track_id' => 'nullable|string|max:100',
                'itunes_track_name' => 'nullable|string|max:255',
                'itunes_artist_name' => 'nullable|string|max:255',
                'itunes_collection_name' => 'nullable|string|max:255',
                'itunes_artwork_url' => 'nullable|string|max:500',
                'itunes_preview_url' => 'nullable|string|max:500',
                'itunes_track_view_url' => 'nullable|string|max:500',
                'itunes_track_time_millis' => 'nullable|integer',
                'itunes_country' => 'nullable|string|max:10',
                'itunes_primary_genre_name' => 'nullable|string|max:100',
                'apple_music_url' => 'nullable|string|max:500',
                'spotify_web_url' => 'nullable|string|max:500',
                'artist_search_term' => 'nullable|string|max:255',
                'track_search_term' => 'nullable|string|max:255',
                // Campos legacy música móvil
                'musica_url' => 'nullable|string|max:500',
                'musica_imagen' => 'nullable|string|max:500',
                'musica_artista' => 'nullable|string|max:255',
                'musica_titulo' => 'nullable|string|max:255',
                'musica_album' => 'nullable|string|max:255',
                'musica_duracion' => 'nullable|string|max:20',
                'musica_genero' => 'nullable|string|max:100',
                'itunes_url' => 'nullable|string|max:500',
            ]);

            // Reintento o doble toque con el mismo uuid: se devuelve el post que ya existe.
            if ($request->filled('client_uuid')) {
                $existente = Post::where('user_id', Auth::id())->where('client_uuid', $request->client_uuid)->first();
                if ($existente) {
                    return $this->respuestaCreado($existente, 200);
                }
            }

            $post = new Post();
            $post->user_id = Auth::id();
            $post->tipo = $request->tipo;
            $post->client_uuid = $request->client_uuid;
            $post->materia = trim((string) $request->materia) ?: null;
            // Las versiones anteriores mandaban "visibilidad" y se ignoraba: lo privado salía público.
            $post->visibility = $request->visibility
                ?? (in_array($request->visibilidad, ['seguidores', 'followers', 'privado', 'solo_seguidores'], true) ? 'followers' : 'public');

            if ($request->filled('descripcion')) {
                $post->descripcion = $request->descripcion;
            }

            // === AQUÍ ENTRA LA OPTIMIZACIÓN WEBP ===
            if ($request->hasFile('imagen')) {
                $file = $request->file('imagen');
                $nombreBase = time() . '_' . \Illuminate\Support\Str::random(6) . '_' . \Illuminate\Support\Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
                
                // Nombres de archivos con extensión WebP
                $nombreFull = $nombreBase . '_full.webp';
                $nombreMini = $nombreBase . '_feed.webp';

                // Iniciamos el motor gráfico
                $manager = new ImageManager(new Driver());
                $img = $manager->read($file);

                // 1. Crear y guardar la versión FULL (1200px)
                $imgFull = clone $img;
                $imgFull->scaleDown(width: 1200)
                        ->toWebp(85) // Calidad 85%
                        ->save(public_path('uploads/' . $nombreFull));

                // 2. Crear y guardar la versión MINI (600px para el feed)
                $imgMini = clone $img;
                $imgMini->scaleDown(width: 600)
                        ->toWebp(70) // Calidad 70%
                        ->save(public_path('uploads/' . $nombreMini));

                // 3. Guardar SOLO los nombres en la base de datos (como lo hacías antes)
                $post->imagen = $nombreFull;
                $post->imagen_mini = $nombreMini; 
                // Nota: Asegúrate de tener 'imagen_mini' en tu modelo Post
            }
            // ===========================================

            if ($request->hasFile('archivo')) {
                $file = $request->file('archivo');
                $nombreArchivo = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('files'), $nombreArchivo);
                $post->archivo = $nombreArchivo;
            }

            // Asignación de campos según tipo (igual que tu versión original)
            if ($request->tipo === 'musica') {
                if ($request->filled('music_source')) $post->music_source = $request->music_source;
                if ($request->filled('itunes_track_id')) $post->itunes_track_id = $request->itunes_track_id;
                if ($request->filled('itunes_track_name')) $post->itunes_track_name = $request->itunes_track_name;
                if ($request->filled('itunes_artist_name')) $post->itunes_artist_name = $request->itunes_artist_name;
                if ($request->filled('itunes_collection_name')) $post->itunes_collection_name = $request->itunes_collection_name;
                if ($request->filled('itunes_artwork_url')) $post->itunes_artwork_url = $request->itunes_artwork_url;
                if ($request->filled('itunes_preview_url')) $post->itunes_preview_url = $request->itunes_preview_url;
                if ($request->filled('itunes_track_view_url')) $post->itunes_track_view_url = $request->itunes_track_view_url;
                if ($request->filled('itunes_track_time_millis')) $post->itunes_track_time_millis = $request->itunes_track_time_millis;
                if ($request->filled('itunes_country')) $post->itunes_country = $request->itunes_country;
                if ($request->filled('itunes_primary_genre_name')) $post->itunes_primary_genre_name = $request->itunes_primary_genre_name;
                if ($request->filled('apple_music_url')) $post->apple_music_url = $request->apple_music_url;
                if ($request->filled('spotify_web_url')) $post->spotify_web_url = $request->spotify_web_url;
                if ($request->filled('artist_search_term')) $post->artist_search_term = $request->artist_search_term;
                if ($request->filled('track_search_term')) $post->track_search_term = $request->track_search_term;

                // Legacy fallback
                if ($request->filled('musica_titulo') && !$request->filled('itunes_track_name')) $post->itunes_track_name = $request->musica_titulo;
                if ($request->filled('musica_artista') && !$request->filled('itunes_artist_name')) $post->itunes_artist_name = $request->musica_artista;
                if ($request->filled('musica_album') && !$request->filled('itunes_collection_name')) $post->itunes_collection_name = $request->musica_album;
                if ($request->filled('musica_imagen') && !$request->filled('itunes_artwork_url')) $post->itunes_artwork_url = $request->musica_imagen;
                if ($request->filled('musica_url') && !$request->filled('itunes_preview_url')) $post->itunes_preview_url = $request->musica_url;
                if ($request->filled('itunes_url') && !$request->filled('itunes_track_view_url')) $post->itunes_track_view_url = $request->itunes_url;
                if ($request->filled('musica_duracion') && !$request->filled('itunes_track_time_millis')) {
                    $duracion = $request->musica_duracion;
                    if (is_numeric($duracion)) $post->itunes_track_time_millis = $duracion;
                }
                if ($request->filled('musica_genero') && !$request->filled('itunes_primary_genre_name')) $post->itunes_primary_genre_name = $request->musica_genero;
                if ($request->filled('titulo')) $post->titulo = $request->titulo;

            } elseif ($request->tipo === 'imagen' || $request->tipo === 'archivo') {
                if ($request->filled('titulo')) $post->titulo = $request->titulo;
            } elseif ($request->tipo === 'texto') {
                if ($request->filled('texto')) $post->texto = $request->texto;
                if ($request->filled('titulo')) $post->titulo = $request->titulo;
            }

            $post->es_pregunta = str_contains(implode(' ', [$post->titulo, $post->descripcion, $post->texto]), '?');

            try {
                $post->save();
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                // Dos envíos simultáneos con el mismo uuid: gana el primero.
                return $this->respuestaCreado(Post::where('user_id', Auth::id())->where('client_uuid', $request->client_uuid)->firstOrFail(), 200);
            }

            ProcessMentionsJob::dispatchSync(
                Auth::id(),
                trim(implode(' ', array_filter([
                    $post->titulo,
                    $post->descripcion,
                    $post->texto,
                ]))),
                'post',
                $post->id
            );

            return $this->respuestaCreado($post, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear post',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Obtiene un post específico con todos sus detalles
     * CORREGIDO: Ahora carga los comentarios de forma jerárquica (padres e hijos)
     */
    public function show(Request $request, Post $post)
    {
        $viewer = $request->user('sanctum');
        if (! $post->canBeViewedBy($viewer)) {
            return response()->json(['success' => false, 'message' => 'Esta publicación no está disponible.'], 404);
        }

        try {
            $presenter = app(HiloPresenter::class);
            $post = $presenter->consulta(Post::query()->whereKey($post->id), $viewer)->firstOrFail();
            $post->load(['likes.user:id,name,username,imagen,insignia,retrato']);
            $post->setRelation('comentarios', $presenter->arbol($post, $viewer));

            foreach (['user_has_liked', 'user_marco_util', 'user_guardo'] as $campo) {
                $post->{$campo} = (bool) $post->{$campo};
            }
            if ($post->imagen) $post->imagen_url = url('uploads/' . $post->imagen);
            if ($post->imagen_mini) $post->imagen_mini_url = url('uploads/' . $post->imagen_mini);
            if ($post->archivo) $post->archivo_url = url('files/' . rawurlencode($post->archivo));

            return response()->json(['success' => true, 'data' => $post]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener post',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /** Hilo recién creado, con la misma forma que devuelve el feed */
    private function respuestaCreado(Post $post, int $status)
    {
        $presenter = app(HiloPresenter::class);
        $completo = $presenter->consulta(Post::query()->whereKey($post->id), Auth::user())->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $presenter->hilo($completo) + ['comentarios' => [], 'likes' => []],
            'message' => 'Post creado exitosamente',
        ], $status);
    }

    /**
     * Agrega las URLs completas de imágenes y archivos a un post del feed
     * (usado por index, filtropost y search)
     */
    private function formatFeedPost($post)
    {
        if ($post->imagen) {
            $post->imagen_url = url('uploads/' . $post->imagen);
        }
        if ($post->imagen_mini) {
            $post->imagen_mini_url = url('uploads/' . $post->imagen_mini);
        }
        if ($post->archivo) {
            $post->archivo_url = url('files/' . $post->archivo);
        }
        if ($post->user && $post->user->imagen) {
            $post->user->imagen_url = url('perfiles/' . $post->user->imagen);
        }
        // Nota: En el feed mantenemos la carga simple para rendimiento.
        // Si necesitas anidamiento en el feed, habría que aplicar la lógica de show() aquí también.
        if ($post->comentarios) {
            $post->comentarios->transform(function ($comentario) {
                if ($comentario->user && $comentario->user->imagen) {
                    $comentario->user->imagen_url = url('perfiles/' . $comentario->user->imagen);
                }
                return $comentario;
            });
        }
        if ($post->likes) {
            $post->likes->transform(function ($like) {
                if ($like->user && $like->user->imagen) {
                    $like->user->imagen_url = url('perfiles/' . $like->user->imagen);
                }
                return $like;
            });
        }
        return $post;
    }

    /**
     * Escapa los comodines de LIKE para que "ana_1" o "100%" se busquen literal.
     * Usa "!" como carácter de escape porque funciona igual en MySQL y SQLite.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    /**
     * Devuelve los posts de un usuario específico
     */
    public function userPosts(Request $request, $userId)
    {
        try {
            $posts = Post::where('user_id', $userId)
                ->visiblePara($request->user('sanctum'))
                ->with(['user', 'comentarios.user:id,name,username,imagen,insignia,retrato', 'likes.user:id,name,username,imagen,insignia,retrato'])
                ->withCount(['comentarios', 'likes'])
                ->latest()->orderByDesc('posts.id')
                ->paginate(20);

            $posts->getCollection()->transform(fn ($post) => $this->formatFeedPost($post));

            return response()->json(['success' => true, 'data' => $posts]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener posts del usuario',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Elimina un post específico
     */
    public function destroy(Post $post)
    {
        try {
            if ($post->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado'
                ], 403);
            }

            $post->delete();

            return response()->json([
                'success' => true,
                'message' => 'Post eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar post',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}