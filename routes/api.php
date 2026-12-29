<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\LikeController;
use App\Http\Controllers\Api\MusicSearchController;
use App\Http\Controllers\Api\UniversidadController;
use App\Http\Controllers\Api\FollowerController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\AppUpdateController;
use App\Http\Controllers\Api\PollController;
use App\Http\Controllers\Api\PollVoteController;
use App\Http\Controllers\Api\Marketplace\FavoriteController;
use App\Http\Controllers\Api\Marketplace\OrderController;
use App\Http\Controllers\Api\Marketplace\MerchantVerificationController;
use App\Http\Controllers\Api\Marketplace\PayPalCheckoutController;
use App\Http\Controllers\Api\Marketplace\ProductVideosController;
use App\Http\Controllers\Api\Marketplace\SmartShoppingController;
use App\Http\Controllers\Api\Marketplace\VerifiedStoreController;
use App\Http\Controllers\Api\Marketplace\ProductCategoryController;
use App\Http\Controllers\Api\Marketplace\ProductController;
use App\Http\Controllers\Api\Marketplace\ProductImageController;
use App\Http\Controllers\Api\Marketplace\StoreController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Rutas públicas (no requieren autenticación)
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/social-login', [AuthController::class, 'socialLogin']);
Route::post('/auth/check-username', [AuthController::class, 'checkUsername']);
Route::post('/auth/check-email', [AuthController::class, 'checkEmail']);
Route::post('/auth/recuperar', [\App\Http\Controllers\Api\RecuperacionController::class, 'solicitar'])->middleware('throttle:5,1');
Route::post('/auth/restablecer', [\App\Http\Controllers\Api\RecuperacionController::class, 'restablecer'])->middleware('throttle:10,1');

// Universidades y Carreras (públicas para el formulario de registro)
Route::get('/universidades', [UniversidadController::class, 'index']);
Route::get('/universidades/{universidadId}/carreras', [UniversidadController::class, 'getCarreras']);
Route::get('/carreras', [UniversidadController::class, 'getAllCarreras']);

// Foro: feed por cursor, hilos nuevos y contexto (públicos; con token se respeta la visibilidad de esa persona)
Route::controller(\App\Http\Controllers\Api\Foro\FeedController::class)->group(function () {
    Route::get('/feed', 'index');
    Route::get('/feed/novedades', 'novedades');
    Route::get('/foro/contexto', 'contexto');
});

// Posts públicos (solo lectura)
Route::get('/posts', [PostController::class, 'index']);
// Debe ir antes de /posts/{post}; si no, "search" se toma como id de post
Route::get('/posts/search', [PostController::class, 'search'])->middleware('throttle:60,1');
Route::get('/posts/{post}', [PostController::class, 'show']);
Route::post('/posts/filter', [PostController::class, 'filtropost']);
Route::get('/posts/user/{userId}', [PostController::class, 'userPosts']);

// Encuestas públicas (solo lectura)
Route::get('/polls', [PollController::class, 'index']);
Route::get('/polls/{poll}', [PollController::class, 'show']);
Route::prefix('marketplace')->group(function () {
    Route::get('/categories', [ProductCategoryController::class, 'index']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/facets', [ProductController::class, 'facets']);
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product');
    Route::get('/products/{product}/related', [ProductController::class, 'related'])->whereNumber('product');
    Route::get('/stores/{store:slug}', [StoreController::class, 'show']);
    Route::get('/verified-stores', [VerifiedStoreController::class, 'index']);
});

// Inicio de sesión con Google (web): el código se canjea aquí para no exponer el client secret.
Route::post('/auth/oauth/google/token', \App\Http\Controllers\Api\GoogleOAuthController::class)->middleware('throttle:10,1');

// Panel del equipo de LaU dentro de la app: revisión de comercios verificados.
// Tokens propios del superusuario, aislados de los de estudiantes (ver AppServiceProvider).
Route::prefix('lau-admin')->group(function () {
    Route::post('/login', [\App\Http\Controllers\Api\Admin\AdminAuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', \App\Http\Middleware\EnsureLauAdmin::class, 'throttle:60,1'])->group(function () {
        Route::get('/me', [\App\Http\Controllers\Api\Admin\AdminAuthController::class, 'me']);
        Route::post('/logout', [\App\Http\Controllers\Api\Admin\AdminAuthController::class, 'logout']);

        Route::controller(\App\Http\Controllers\Api\Admin\MerchantReviewController::class)->prefix('merchants')->group(function () {
            Route::get('/', 'index');
            Route::get('/{verification}', 'show')->whereNumber('verification');
            Route::post('/{verification}/approve', 'approve')->whereNumber('verification');
            Route::post('/{verification}/reject', 'reject')->whereNumber('verification');
            Route::post('/{verification}/suspend', 'suspend')->whereNumber('verification');
            Route::post('/{verification}/paypal', 'refreshPayPal')->whereNumber('verification');
            Route::get('/{verification}/document', 'document')->whereNumber('verification');
            Route::get('/{verification}/documents/{kind}', 'document')->whereNumber('verification')
                ->whereIn('kind', array_keys(\App\Models\StoreVerification::DOCUMENTS));
            Route::post('/gateways/{gateway}/approve', 'approveGateway')->whereNumber('gateway');
            Route::post('/gateways/{gateway}/reject', 'rejectGateway')->whereNumber('gateway');
        });

        // Campus (ubicación y área de entrega) y ferias con anuncio por campus.
        Route::controller(\App\Http\Controllers\Api\Admin\CampusAdminController::class)->group(function () {
            Route::get('/universidades', 'campuses');
            Route::put('/universidades/{universidad}/ubicacion', 'updateLocation')->whereNumber('universidad');
            Route::get('/ferias', 'ferias');
            Route::post('/ferias', 'storeFeria');
            Route::put('/ferias/{feria}', 'updateFeria')->whereNumber('feria');
            Route::delete('/ferias/{feria}', 'destroyFeria')->whereNumber('feria');
        });
    });
});

// Búsqueda de música iTunes (público)
Route::get('/music/search', [MusicSearchController::class, 'search']);
Route::get('/music/track', [MusicSearchController::class, 'getTrack']);
Route::get('/music/genre', [MusicSearchController::class, 'searchByGenre']);
Route::get('/music/popular', [MusicSearchController::class, 'getPopular']);

Route::get('/check-update', [AppUpdateController::class, 'checkUpdate']);

/*
|--------------------------------------------------------------------------
| GRUPO 1: autenticados AUNQUE NO tengan el correo verificado
|--------------------------------------------------------------------------
| El usuario sin verificar debe poder: pedir/validar el código, ver sus
| datos, cerrar sesión y enviar un reporte si no logra verificar.
*/
Route::middleware('auth:sanctum')->group(function () {
    // Verificación de correo por código
    Route::prefix('auth/email')->group(function () {
        Route::post('/send-code',   [EmailVerificationController::class, 'sendCode'])->middleware('throttle:6,1');
        Route::post('/verify-code', [EmailVerificationController::class, 'verifyCode'])->middleware('throttle:10,1');
    });

    // Sesión y datos propios
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::get('/auth/user', [AuthController::class, 'me']); // Alias para compatibilidad

    // Reportes (quien no puede verificar su correo debe poder reportar)
    Route::post('/reportes', [ReporteController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| GRUPO 2: autenticados Y con correo verificado
|--------------------------------------------------------------------------
| ⚠️ Activar 'verified.code' SOLO cuando el front (VerifyEmailView + interceptor)
| ya esté publicado. Antes de eso, usa solo 'auth:sanctum'.
*/
Route::middleware(['auth:sanctum', 'verified.code'])->group(function () {
    Route::post('/realtime/auth', \App\Http\Controllers\Api\RealtimeAuthController::class);
    Route::get('/tasks-stats', [\App\Http\Controllers\Api\TaskController::class, 'stats']);
    Route::apiResource('tasks', \App\Http\Controllers\Api\TaskController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::prefix('pomodoro')->controller(\App\Http\Controllers\Api\StudyController::class)->group(function () {
        Route::get('preferences', 'preferences');
        Route::put('preferences', 'updatePreferences');
        Route::post('start', 'start');
        Route::post('complete', 'finish');
        Route::post('cancel', 'cancel');
        Route::get('active', 'active');
        Route::get('sessions', 'history');
        Route::get('stats', 'stats');
        Route::get('leaderboard', 'leaderboard');
        Route::get('calendar', 'calendar');
        Route::get('now', 'now');
    });

    // Mesas: estudiar con amigos en tiempo real
    Route::prefix('mesas')->controller(\App\Http\Controllers\Api\MesaController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware('throttle:20,1');
        Route::get('/{mesa}', 'show')->middleware('throttle:60,1');
        Route::patch('/{mesa}', 'update');
        Route::post('/{mesa}/sentarse', 'sentarse')->middleware('throttle:30,1');
        Route::post('/{mesa}/levantarse', 'levantarse');
        Route::post('/{mesa}/arrancar', 'arrancar');
        Route::post('/{mesa}/detener', 'detener');
        Route::post('/{mesa}/pausa', 'pausa');
        Route::post('/{mesa}/latido', 'latido');
        Route::post('/{mesa}/gesto', 'gesto')->middleware('throttle:40,1');
        Route::get('/{mesa}/amigos', 'amigos');
        Route::post('/{mesa}/invitar', 'invitar')->middleware('throttle:10,1');
    });

    Route::prefix('marketplace')->group(function () {
        Route::post('/images', [ProductImageController::class, 'store']);
        Route::delete('/images/{image}', [ProductImageController::class, 'destroy'])->whereNumber('image');

        Route::post('/products', [ProductController::class, 'store']);
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])->whereNumber('product');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->whereNumber('product');

        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->whereNumber('order');
        Route::post('/orders/{order}/deliver', [OrderController::class, 'deliver'])->whereNumber('order');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order');

        Route::post('/store', [StoreController::class, 'store']);
        Route::match(['put', 'patch'], '/store', [StoreController::class, 'update']);

        // Favoritos: privados y guardados en la cuenta.
        Route::put('/products/{product}/favorite', [FavoriteController::class, 'store'])->whereNumber('product');
        Route::delete('/products/{product}/favorite', [FavoriteController::class, 'destroy'])->whereNumber('product');
        Route::get('/my/favorites', [FavoriteController::class, 'index']);
        Route::get('/my/favorites/ids', [FavoriteController::class, 'ids']);

        Route::get('/my/products', [ProductController::class, 'mine']);
        Route::get('/my/orders', [OrderController::class, 'purchases']);
        Route::get('/my/sales', [OrderController::class, 'sales']);
        Route::get('/my/store', [StoreController::class, 'mine']);
        Route::get('/my/dashboard', [StoreController::class, 'dashboard']);

        // Comercios verificados: solicitud legal y conexión con PayPal.
        Route::get('/my/verification', [MerchantVerificationController::class, 'show']);
        Route::post('/my/verification', [MerchantVerificationController::class, 'submit'])->middleware('throttle:6,1');
        // Pasarelas de pago: aparte de la verificación y opcionales (PayPal hoy, otras a futuro).
        Route::post('/my/payment-gateways', [MerchantVerificationController::class, 'requestGateway'])->middleware('throttle:6,1');
        Route::post('/my/paypal/connect', [MerchantVerificationController::class, 'connect'])->middleware('throttle:10,1');
        Route::post('/my/paypal/refresh', [MerchantVerificationController::class, 'refresh'])->middleware('throttle:20,1');

        // Pago con PayPal de productos de comercios verificados.
        Route::prefix('paypal')->middleware('throttle:30,1')->group(function () {
            Route::post('/quote', [PayPalCheckoutController::class, 'quote']);
            Route::post('/orders', [PayPalCheckoutController::class, 'store']);
            Route::post('/orders/{paypalOrderId}/capture', [PayPalCheckoutController::class, 'capture'])
                ->where('paypalOrderId', '[A-Z0-9]{8,64}');
        });

        // Búsqueda inteligente con Jev (TypeSafe AI) y videos de reseñas filtrados por Jev.
        Route::post('/smart-shopping', SmartShoppingController::class)->middleware('throttle:12,1');
        Route::get('/products/{product}/videos', ProductVideosController::class)->whereNumber('product')->middleware('throttle:20,1');

        // Campus en el mapa (entregas solo dentro de un campus), ferias y el producto en la web por su foto.
        Route::get('/campus-map', [\App\Http\Controllers\Api\Marketplace\CampusController::class, 'map']);
        Route::get('/ferias', [\App\Http\Controllers\Api\Marketplace\CampusController::class, 'ferias']);
        Route::get('/products/{product}/web-links', [\App\Http\Controllers\Api\Marketplace\CampusController::class, 'webLinks'])
            ->whereNumber('product')->middleware('throttle:20,1');

        // Agente de compras (chat con historial): modelo de lenguaje abierto + juicios de Jev.
        Route::controller(\App\Http\Controllers\Api\Marketplace\AgentConversationController::class)->prefix('agent/conversations')->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store')->middleware('throttle:10,1');
            Route::get('/{conversation}', 'show')->whereNumber('conversation');
            Route::post('/{conversation}/messages', 'message')->whereNumber('conversation')->middleware('throttle:12,1');
            Route::delete('/{conversation}', 'destroy')->whereNumber('conversation');
        });
    });

    Route::put('/user/edit', [AuthController::class, 'edit']); // Editar perfil

    //followers count
    Route::get('/auth/followers/{id}', [FollowerController::class, 'followers']); // Alias para compatibilidad
    Route::get('/auth/following/{id}', [FollowerController::class, 'following']);

    // Posts protegidos (crear y eliminar requieren autenticación)
    Route::post('/posts', [PostController::class, 'store']);
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);

    // Comentarios
    Route::get('/posts/{post}/comments', [CommentController::class, 'index']); // Listar comentarios de un post
    Route::post('/posts/{post}/comments', [CommentController::class, 'store']); // Crear comentario
    Route::get('/comments/{comentario}', [CommentController::class, 'show']); // Ver comentario específico
    Route::put('/comments/{comentario}', [CommentController::class, 'update']); // Editar comentario
    Route::delete('/comments/{comentario}', [CommentController::class, 'destroy']); // Eliminar comentario
    Route::get('/comments/{comentario}/replies', [CommentController::class, 'replies']); // Ver respuestas

    // Likes
    Route::post('/posts/{post}/like', [LikeController::class, 'toggle']); // Dar/quitar like (toggle)
    Route::get('/posts/{post}/likes', [LikeController::class, 'index']); // Listar usuarios que dieron like
    Route::get('/posts/{post}/like/check', [LikeController::class, 'check']); // Verificar si el usuario dio like

    // "Me sirve": explícito, reversible e idempotente (PUT marca, DELETE quita). No reemplaza a los likes.
    Route::controller(\App\Http\Controllers\Api\Foro\UtilidadController::class)->middleware('throttle:120,1')->group(function () {
        Route::put('/posts/{post}/utilidad', 'marcarPost');
        Route::delete('/posts/{post}/utilidad', 'quitarPost');
        Route::put('/comments/{comentario}/utilidad', 'marcarComentario');
        Route::delete('/comments/{comentario}/utilidad', 'quitarComentario');
    });

    // Guardados (privados)
    Route::get('/guardados', [\App\Http\Controllers\Api\Foro\GuardadoController::class, 'index']);
    Route::put('/posts/{post}/guardado', [\App\Http\Controllers\Api\Foro\GuardadoController::class, 'store']);
    Route::delete('/posts/{post}/guardado', [\App\Http\Controllers\Api\Foro\GuardadoController::class, 'destroy']);

    // Portada del inicio: depende de quién mira (visibilidad, campus y anuncios vistos)
    Route::get('/foro/portada', \App\Http\Controllers\Api\Foro\PortadaController::class);

    // Stickers para decorar el perfil
    Route::controller(\App\Http\Controllers\Api\Foro\StickerController::class)->prefix('stickers')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store')->middleware('throttle:20,1');
        Route::get('/giphy', 'giphy')->middleware('throttle:40,1');
        Route::delete('/{clave}', 'destroy');
    });

    // Ficha de estudiante
    Route::controller(\App\Http\Controllers\Api\Foro\PerfilController::class)->prefix('perfil')->group(function () {
        Route::patch('/', 'update');
        Route::post('/retrato', 'retrato')->middleware('throttle:20,1');
        Route::delete('/retrato/recorte', 'deshacerRetrato');
        Route::put('/retrato/avatar', 'avatar')->middleware('throttle:30,1');
        Route::put('/rincon', 'rincon')->middleware('throttle:40,1');
        Route::get('/{usuario}', 'show');
        Route::get('/{usuario}/hilos', 'hilos');
        Route::get('/{usuario}/respuestas', 'respuestas');
    });

    // Usuarios
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/search', [UserController::class, 'search']);
    Route::get('/users/search-friends', [UserController::class, 'searchFriends']);
    Route::get('/users/{userIdentifier}/posts', [UserController::class, 'posts']); // Posts de un usuario específico
    Route::get('/users/{userIdentifier}/stats', [UserController::class, 'stats']); // Estadísticas completas del usuario
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::get('/user/{usuario_username}', [UserController::class, 'foreignUser']); // Alias para compatibilidad

    // Sistema de Seguimiento (Follow/Unfollow)
    Route::post('/users/{id}/follow', [FollowerController::class, 'follow']); // Seguir usuario
    Route::post('/users/{id}/unfollow', [FollowerController::class, 'unfollow']); // Dejar de seguir
    Route::post('/users/{id}/follow/toggle', [FollowerController::class, 'toggle']); // Toggle follow/unfollow
    Route::get('/users/{id}/follow/check', [FollowerController::class, 'check']); // Verificar si sigue
    Route::get('/users/{id}/followers', [FollowerController::class, 'followers']); // Lista de seguidores
    Route::get('/users/{id}/following', [FollowerController::class, 'following']); // Lista de seguidos
    Route::get('/users/{id}/follow/stats', [FollowerController::class, 'stats']); // Estadísticas de seguimiento

    // Notificaciones (likes, comentarios, seguidores)
    Route::get('/notifications', [NotificationController::class, 'index']); // Todas las notificaciones
    Route::get('/notifications/unread', [NotificationController::class, 'unread']); // Solo no leídas
    Route::get('/notifications/count', [NotificationController::class, 'count']); // Contador de no leídas
    Route::get('/notifications/type', [NotificationController::class, 'byType']); // Filtrar por tipo
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']); // Marcar una como leída
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']); // Marcar todas como leídas
    Route::delete('/notifications/clear-read', [NotificationController::class, 'clearRead']); // Limpiar leídas (antes de {notification}, que se la quedaba)
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']); // Eliminar una notificación

    // Push Notifications - Registro de tokens de dispositivo
    Route::post('/notifications/register-device', [NotificationController::class, 'registerDevice']); // Registrar token FCM
    Route::post('/notifications/unregister-device', [NotificationController::class, 'unregisterDevice']); // Desregistrar token FCM

    // ========== CHAT ROUTES ==========
    Route::get('/chat/contacts', [App\Http\Controllers\Api\ChatApiController::class, 'getContactsJSON']);
    Route::get('/chat/favorites', [App\Http\Controllers\Api\ChatApiController::class, 'getFavoritesJSON']);
    Route::post('/chat/messages', [App\Http\Controllers\Api\ChatApiController::class, 'fetchMessagesJSON']);
    Route::post('/chat/send', [App\Http\Controllers\Api\ChatApiController::class, 'sendMessageJSON']);
    Route::post('/chat/typing', [App\Http\Controllers\Api\ChatApiController::class, 'typing']);
    Route::post('/chat/auth', [App\Http\Controllers\Api\ChatApiController::class, 'pusherAuth']);
    Route::post('/chat/favorite', [App\Http\Controllers\Api\ChatApiController::class, 'toggleFavorite']);
    Route::post('/chat/checkFavorite', [App\Http\Controllers\Api\ChatApiController::class, 'checkFavorite']);
    Route::post('/chat/shared', [App\Http\Controllers\Api\ChatApiController::class, 'getSharedPhotos']);
    Route::post('/chat/makeSeen', [App\Http\Controllers\Api\ChatApiController::class, 'makeSeen']);
    Route::get('/chat/unread-count', [App\Http\Controllers\Api\ChatApiController::class, 'unreadCount']);

    // Banner de la app
    Route::get('/banners/active', [BannerController::class, 'getActive']);

    Route::post('/banners/{banner}/view', [BannerController::class, 'markViewed']);

    // ========== ENCUESTAS (POLLS) ROUTES ==========
    Route::post('/polls', [PollController::class, 'store']); // Crear encuesta
    Route::delete('/polls/{poll}', [PollController::class, 'destroy']); // Eliminar encuesta (solo dueño)
    Route::post('/polls/{poll}/vote', [PollVoteController::class, 'store']); // Votar en encuesta
});

// Ruta de prueba de la API
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API funcionando correctamente',
        'timestamp' => now()
    ]);
});