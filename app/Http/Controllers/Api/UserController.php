<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function searchFriends(Request $request)
    {
        $query = trim((string) $request->query('query', ''));

        if ($query === '') {
            return response()->json(['success' => true, 'data' => []]);
        }

        $currentUserId = Auth::id();
        $users = User::query()
            ->select(['id', 'name', 'username', 'imagen', 'insignia'])
            ->where('id', '!=', $currentUserId)
            ->where(function ($builder) use ($query) {
                $builder->where('username', 'like', "%{$query}%")
                    ->orWhere('name', 'like', "%{$query}%");
            })
            ->whereExists(function ($builder) use ($currentUserId) {
                $builder->selectRaw('1')
                    ->from('followers')
                    ->whereColumn('followers.user_id', 'users.id')
                    ->where('followers.follower_id', $currentUserId);
            })
            ->whereExists(function ($builder) use ($currentUserId) {
                $builder->selectRaw('1')
                    ->from('followers')
                    ->whereColumn('followers.follower_id', 'users.id')
                    ->where('followers.user_id', $currentUserId);
            })
            ->orderBy('username')
            ->limit(10)
            ->get()
            ->each(function (User $user): void {
                if ($user->imagen) {
                    $user->imagen_url = url('perfiles/' . $user->imagen);
                }
            });

        return response()->json(['success' => true, 'data' => $users]);
    }

    /**
     * Obtiene la lista paginada de usuarios con filtros de búsqueda
     */
    public function index(Request $request) // <-- IMPORTANTE: Agregar Request $request
    {
        try {
            $query = User::with(['universidad', 'carrera'])
                ->select(['id', 'name', 'username', 'imagen', 'insignia', 'retrato', 'universidad_id', 'carrera_id', 'oculta_carrera', 'oculta_universidad'])
                ->withCount('followers')
                ->withExists([
                    'followers as is_following' => fn ($q) => $q->where('follower_id', Auth::id()),
                ]);

            if ($request->has('search') && !empty($request->search)) {
                // Cada palabra debe aparecer en el nombre, el usuario, la carrera o la universidad visibles
                foreach (array_slice(preg_split('/\s+/u', trim((string) $request->search), -1, PREG_SPLIT_NO_EMPTY), 0, 5) as $palabra) {
                    $termino = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], ltrim($palabra, '@')).'%';
                    $query->where(function ($q) use ($termino) {
                        $q->whereRaw("name LIKE ? ESCAPE '!'", [$termino])
                            ->orWhereRaw("username LIKE ? ESCAPE '!'", [$termino])
                            ->orWhere(fn ($q) => $q->where('oculta_carrera', false)->whereHas('carrera', fn ($c) => $c->whereRaw("nombre LIKE ? ESCAPE '!'", [$termino])))
                            ->orWhere(fn ($q) => $q->where('oculta_universidad', false)->whereHas('universidad', fn ($u) => $u->whereRaw("nombre LIKE ? ESCAPE '!'", [$termino])));
                    });
                }
                // Primero quien empieza con lo buscado
                $inicio = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], ltrim(trim((string) $request->search), '@')).'%';
                $query->orderByRaw("CASE WHEN username LIKE ? ESCAPE '!' OR name LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$inicio, $inicio]);
            }

            if ($request->has('universidad_id') && !empty($request->universidad_id)) {
                $query->where('universidad_id', $request->universidad_id)->where('oculta_universidad', false);
            }

            if ($request->has('carrera_id') && !empty($request->carrera_id)) {
                $query->where('carrera_id', $request->carrera_id)->where('oculta_carrera', false);
            }

            if ($request->has('order') && !empty($request->order)) {
                switch ($request->order) {
                    case 'ABC':
                        $query->orderBy('name', 'asc');
                        break;
                    case 'CBA':
                        $query->orderBy('name', 'desc');
                        break;
                    case 'ASC':
                        $query->orderBy('id', 'asc');
                        break;
                    case 'DESC':
                        $query->orderBy('id', 'desc');
                        break;
                }
            } else {
                $query->orderBy('id', 'desc');
            }

            $users = $query->paginate(20);

            $users->getCollection()->transform(function ($user) {
                if ($user->imagen) {
                    $user->imagen_url = url('perfiles/'.$user->imagen);
                }

                return $user->paraMostrarA(Auth::user());
            });

            return response()->json([
                'success' => true,
                'data' => $users,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener usuarios',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function foreignUser($usuario_username)
    {
        try {
            $user = User::with(['universidad', 'carrera'])
                ->where('username', $usuario_username)
                ->select(['id', 'name', 'username', 'imagen', 'insignia', 'retrato', 'universidad_id', 'carrera_id', 'oculta_carrera', 'oculta_universidad'])
                ->firstOrFail();

            if ($user->imagen) {
                $user->imagen_url = url('perfiles/'.$user->imagen);
            }
            $user->paraMostrarA(Auth::user());

            return response()->json([
                'success' => true,
                'data' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo obtener el usuario',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    public function show(User $user)
    {
        try {
            $user->load(['universidad', 'carrera']);

            $user->load(['posts' => function ($query) {
                $query->visiblePara(Auth::user())->with(['comentarios', 'likes'])->latest()->limit(20);
            }]);

            $user->loadCount(['posts', 'followers', 'following']);

            if ($user->imagen) {
                $user->imagen_url = url('perfiles/'.$user->imagen);
            }
            $user->paraMostrarA(Auth::user());

            return response()->json([
                'success' => true,
                'data' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function search(Request $request)
    {
        try {
            $query = $request->input('q');

            $users = User::with(['universidad', 'carrera'])
                ->where('name', 'like', "%{$query}%")
                ->orWhere('username', 'like', "%{$query}%")
                ->select(['id', 'name', 'username', 'imagen', 'insignia', 'retrato', 'universidad_id', 'carrera_id', 'oculta_carrera', 'oculta_universidad'])
                ->take(10)
                ->get();

            $users->transform(function ($user) {
                if ($user->imagen) {
                    $user->imagen_url = url('perfiles/'.$user->imagen);
                }

                return $user->paraMostrarA(Auth::user());
            });

            return response()->json([
                'success' => true,
                'data' => $users,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error en búsqueda',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function posts($userIdentifier)
    {
        try {
            $user = is_numeric($userIdentifier)
                ? User::find($userIdentifier)
                : User::where('username', $userIdentifier)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado.',
                ], 404);
            }

            $posts = Post::where('user_id', $user->id)
                ->visiblePara(Auth::user())
                ->with(['user', 'comentarios.user:id,name,username,imagen,insignia,retrato', 'likes'])
                ->withCount(['comentarios', 'likes', 'utilidades'])
                ->latest()->orderByDesc('posts.id')
                ->paginate(20);

            $posts->getCollection()->transform(function ($post) {
                if ($post->imagen) {
                    $post->imagen_url = url('uploads/'.$post->imagen);
                }

                if ($post->archivo) {
                    $post->archivo_url = url('files/'.$post->archivo);
                }

                if ($post->user && $post->user->imagen) {
                    $post->user->setAttribute('imagen_url', url('perfiles/'.$post->user->imagen));
                }

                if ($post->comentarios) {
                    $post->comentarios->transform(function ($comentario) {
                        if ($comentario->user && $comentario->user->imagen) {
                            $comentario->user->setAttribute(
                                'imagen_url',
                                url('perfiles/'.$comentario->user->imagen)
                            );
                        }

                        return $comentario;
                    });
                }

                return $post;
            });

            return response()->json([
                'success' => true,
                'data' => $posts,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener posts del usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function stats($userIdentifier)
    {
        try {
            $user = is_numeric($userIdentifier)
                ? User::find($userIdentifier)
                : User::where('username', $userIdentifier)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado.',
                ], 404);
            }

            $user->loadCount(['posts', 'followers', 'following']);

            $propios = fn ($q) => $q->select('id')->from('posts')->where('user_id', $user->id);
            $totalLikes = \App\Models\Like::whereIn('post_id', $propios)->count();
            $totalComments = \App\Models\Comentario::whereIn('post_id', $propios)->count();
            $user->paraMostrarA(Auth::user());

            $isFollowing = false;
            if (Auth::check() && Auth::id() !== $user->id) {
                $isFollowing = $user->followers()
                    ->where('follower_id', Auth::id())
                    ->exists();
            }

            $profileImageUrl = $user->imagen
                ? url('perfiles/'.$user->imagen)
                : null;

            return response()->json([
                'success' => true,
                'data' => [
                    'user_id' => $user->id,
                    'username' => $user->username,
                    'name' => $user->name,
                    'imagen' => $user->imagen,
                    'imagen_url' => $profileImageUrl,
                    'insignia' => $user->insignia,
                    'posts_count' => $user->posts_count,
                    'followers_count' => $user->followers_count,
                    'following_count' => $user->following_count,
                    'total_likes_received' => $totalLikes,
                    'total_comments_received' => $totalComments,
                    'is_following' => $isFollowing,
                    'universidad' => $user->universidad,
                    'carrera' => $user->carrera,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas del usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}