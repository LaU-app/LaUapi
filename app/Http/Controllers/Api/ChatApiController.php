<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\ChMessage;
use App\Models\ChFavorite;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Pusher\Pusher;
use App\Http\Controllers\Api\NotificationController;

class ChatApiController extends Controller
{
    // 1. LISTA DE CONTACTOS
    public function getContactsJSON(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json([], 401);

        // Un resumen por conversación en una sola consulta. Antes eran dos consultas por cada cuenta registrada.
        $resumen = DB::query()->fromSub(
            ChMessage::query()->toBase()
                ->where('from_id', $user->id)->orWhere('to_id', $user->id)
                ->selectRaw('CASE WHEN from_id = ? THEN to_id ELSE from_id END AS contacto, created_at, CASE WHEN to_id = ? AND from_id <> ? AND seen = 0 THEN 1 ELSE 0 END AS nuevo', [$user->id, $user->id, $user->id]),
            'm'
        )->selectRaw('contacto, MAX(created_at) AS ultimo, SUM(nuevo) AS nuevos')
            ->groupBy('contacto')->orderByDesc('ultimo')->limit(200)->get();

        $personas = User::whereIn('id', $resumen->pluck('contacto'))->get()->keyBy('id');
        $ultimos = ChMessage::query()
            ->where(function ($q) use ($resumen, $user) {
                $q->whereRaw('1 = 0');
                foreach ($resumen as $r) {
                    $q->orWhere(fn ($q) => $q->where('created_at', $r->ultimo)->where(fn ($q) => $q
                        ->where(fn ($q) => $q->where('from_id', $user->id)->where('to_id', $r->contacto))
                        ->orWhere(fn ($q) => $q->where('from_id', $r->contacto)->where('to_id', $user->id))));
                }
            })->get()->keyBy(fn ($m) => (int) $m->from_id === $user->id ? (int) $m->to_id : (int) $m->from_id);

        return response()->json($resumen->filter(fn ($r) => $personas->has($r->contacto) && $ultimos->has((int) $r->contacto))->map(function ($r) use ($personas, $ultimos, $user) {
            $contacto = $personas[$r->contacto];
            $mensaje = $ultimos[(int) $r->contacto];

            return [
                'id' => $contacto->id,
                'name' => $contacto->name ?? $contacto->username,
                'username' => $contacto->username, // Para redirección
                'imagen_url' => $contacto->imagen ? url('perfiles/' . $contacto->imagen) : null,
                'retrato' => $contacto->retrato,
                'last_message' => $mensaje->attachment ? '📎 Archivo' : $mensaje->body,
                'last_message_mine' => (int) $mensaje->from_id === $user->id,
                'last_message_seen' => (bool) $mensaje->seen,
                'last_message_time' => $mensaje->created_at->diffForHumans(),
                'last_message_date' => $mensaje->created_at,
                'unread_count' => (int) $r->nuevos,
                'is_online' => $contacto->isOnline(),
            ];
        })->values());
    }

    // 2. OBTENER MENSAJES (Rutas Relativas)
    public function fetchMessagesJSON(Request $request)
    {
        $request->validate(['id' => 'required|integer', 'limit' => 'nullable|integer|min:1|max:100', 'before' => 'nullable|uuid']);
        $consulta = $this->conversacion(Auth::id(), (int) $request->id);

        // Contrato anterior: sin "limit" se devuelve el arreglo completo en orden cronológico.
        if (! $request->filled('limit')) {
            return response()->json($consulta->orderBy('created_at')->orderBy('id')->get()->map(fn ($m) => $this->conAdjunto($m)));
        }

        // Paginación hacia atrás por (created_at, id): los mensajes nuevos no desplazan las páginas.
        if ($request->filled('before')) {
            $ancla = $this->conversacion(Auth::id(), (int) $request->id)->whereKey($request->before)->first();
            abort_unless($ancla, 404, 'Ese mensaje no es de esta conversación.');
            $consulta->where(fn ($q) => $q->where('created_at', '<', $ancla->created_at)
                ->orWhere(fn ($q) => $q->where('created_at', $ancla->created_at)->where('id', '<', $ancla->id)));
        }
        $mensajes = $consulta->orderByDesc('created_at')->orderByDesc('id')->limit($request->integer('limit') + 1)->get();
        $hayMas = $mensajes->count() > $request->integer('limit');

        return response()->json([
            'success' => true,
            'data' => $mensajes->take($request->integer('limit'))->reverse()->map(fn ($m) => $this->conAdjunto($m))->values(),
            'has_more' => $hayMas,
        ]);
    }

    /** Solo mensajes entre estas dos cuentas: nadie más puede leer el hilo. */
    private function conversacion(int $yo, int $otra)
    {
        return ChMessage::query()->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('from_id', $yo)->where('to_id', $otra))
            ->orWhere(fn ($q) => $q->where('from_id', $otra)->where('to_id', $yo)));
    }

    private function conAdjunto(ChMessage $msg): ChMessage
    {
        $att = $msg->attachment ? json_decode($msg->attachment) : null;
        if (is_object($att)) {
            $msg->attachment_url = '/storage/attachments/' . ($att->new_name ?? ''); // ruta relativa
            $msg->attachment_type = $att->type ?? 'file';
            $msg->attachment_name = html_entity_decode($att->old_name ?? 'Archivo');
        }

        return $msg;
    }

    /** El mensaje ya está guardado: si el aviso en vivo falla, no se convierte en un error de envío. */
    private function avisar(string $canal, string $evento, array $datos): void
    {
        try {
            Chatify::push($canal, $evento, $datos);
        } catch (\Throwable $e) {
            Log::warning('No se pudo avisar en tiempo real: ' . $e->getMessage());
        }
    }

    // 3. ENVIAR MENSAJE
    public function sendMessageJSON(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'id' => 'required|integer|exists:users,id',
            'message' => 'nullable|string|max:5000|required_without:file',
            'file' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,zip,txt',
            'client_id' => 'nullable|uuid',
        ]);
        abort_if((int) $request->id === $user->id, 422, 'No podés escribirte a vos.');

        // El id lo propone la app: un reintento devuelve el mismo mensaje en vez de duplicarlo.
        if ($request->filled('client_id') && ($existente = ChMessage::find($request->client_id))) {
            abort_unless((int) $existente->from_id === $user->id && (int) $existente->to_id === (int) $request->id, 409, 'Ese identificador ya está en uso.');

            return response()->json($this->conAdjunto($existente));
        }

        $attachment = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('attachments', $fileName, 'public');

            $attachment = json_encode([
                'new_name' => $fileName,
                // La columna guarda 255 caracteres: un nombre largo cortaba el JSON y se perdía el adjunto
                'old_name' => Str::limit(Str::ascii($file->getClientOriginalName()), 90),
                'type' => $file->getClientOriginalExtension(),
                'size' => $file->getSize(),
            ]);
        }

        $message = new ChMessage();
        $message->id = $request->input('client_id') ?: (string) Str::uuid7();
        $message->from_id = $user->id;
        $message->to_id = $request->id;
        $message->body = $request->message;
        $message->attachment = $attachment;
        $message->seen = 0;
        $message->created_at = now();
        $message->updated_at = now();
        $message->save();

        // Datos Pusher
        $pusherData = [
            'from_id' => $user->id,
            'to_id' => $request->id,
            'body' => $message->body,
            'attachment' => $attachment,
            'id' => $message->id,
            'created_at' => $message->created_at->toISOString(),
            'seen' => 0
        ];

        if ($attachment) {
            $att = json_decode($attachment);
            $attachmentUrl = '/storage/attachments/' . $att->new_name;
            $this->conAdjunto($message);
            $pusherData['attachment_url'] = $attachmentUrl;
            $pusherData['attachment_type'] = $message->attachment_type;
            $pusherData['attachment_name'] = $message->attachment_name;
        }

        $this->avisar('private-chatify.' . $request->id, 'messaging', $pusherData);

        // Enviar notificación push al destinatario
        $messageBody = $message->body ?? '📎 Te envió una imagen';
        NotificationController::sendPushNotification(
            $request->id,
            $user->name ?? $user->username,
            $messageBody,
            [
                'type' => 'message',
                'chat_user_id' => (string) $user->id,
                'message_id' => (string) $message->id,
                'sender_name' => $user->name ?? $user->username,
                'sender_avatar' => $user->imagen ? url('perfiles/' . $user->imagen) : null,
            ]
        );

        return response()->json($message);
    }

    // 4. FAVORITOS
    public function toggleFavorite(Request $request)
    {
        $user = Auth::user();
        $targetId = $request->id;
        $favorite = ChFavorite::where('user_id', $user->id)->where('favorite_id', $targetId)->first();

        if ($favorite) {
            $favorite->delete();
            return response()->json(['status' => 'removed']);
        } else {
            $newFav = new ChFavorite();
            $newFav->id = Str::uuid();
            $newFav->user_id = $user->id;
            $newFav->favorite_id = $targetId;
            $newFav->save();
            return response()->json(['status' => 'added']);
        }
    }

    public function checkFavorite(Request $request)
    {
        $exists = ChFavorite::where('user_id', Auth::id())->where('favorite_id', $request->id)->exists();
        return response()->json(['is_favorite' => $exists]);
    }

    public function getFavoritesJSON(Request $request)
    {
        $user = Auth::user();
        $favoriteIds = ChFavorite::where('user_id', $user->id)->pluck('favorite_id');
        $favorites = User::whereIn('id', $favoriteIds)->get()->map(function ($fav) {
            $avatarUrl = $fav->imagen ? url('perfiles/' . $fav->imagen) : null;
            return [
                'id' => $fav->id,
                'name' => $fav->name ?? $fav->username,
                'imagen_url' => $avatarUrl
            ];
        });
        return response()->json($favorites);
    }

    // 5. SHARED PHOTOS
    public function getSharedPhotos(Request $request)
    {
        $user = Auth::user();
        $userId = $request->id;
        $images = $this->conversacion($user->id, (int) $userId)->whereNotNull('attachment')->orderBy('created_at', 'desc')->get()->map(function ($msg) {
            $att = json_decode($msg->attachment);
            if (!is_object($att)) return null;
            $ext = strtolower($att->type ?? '');
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'])) {
                return [
                    'id' => $msg->id,
                    'url' => '/storage/attachments/' . ($att->new_name ?? ''), // Ruta relativa
                    'name' => $att->old_name ?? 'Imagen'
                ];
            }
        })->filter()->values();
        return response()->json($images);
    }

    // 6. PUSHER AUTH
    public function pusherAuth(Request $request)
    {
        $user = Auth::user();
        if (!$request->channel_name || !$request->socket_id) return response()->json(['message' => 'Datos faltantes'], 400);

        $channelId = str_replace('private-chatify.', '', $request->channel_name);
        if ((string)$channelId !== (string)$user->id) return response()->json(['message' => 'Unauthorized'], 403);

        try {
            $pusher = new Pusher(
                config('chatify.pusher.key'),
                config('chatify.pusher.secret'),
                config('chatify.pusher.app_id'),
                config('chatify.pusher.options')
            );
            $auth = $pusher->socket_auth($request->channel_name, $request->socket_id);
            return response($auth, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function typing(Request $request)
    {
        $this->avisar('private-chatify.' . $request->id, 'client-typing', ['from_id' => Auth::id(), 'typing' => true]);
        return response()->json(['status' => 'ok']);
    }

    public function makeSeen(Request $request)
    {
        $user = Auth::user();
        ChMessage::where('from_id', $request->id)->where('to_id', $user->id)->where('seen', 0)->update(['seen' => 1]);
        $this->avisar('private-chatify.' . $request->id, 'client-seen', ['from_id' => $user->id, 'seen' => true]);
        return response()->json(['status' => 'seen']);
    }

    // 7. CONTADOR DE MENSAJES NO LEÍDOS
    /**
     * Obtener el total de mensajes no leídos de todos los chats
     * 
     * GET /api/chat/unread-count
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function unreadCount()
    {
        try {
            $userId = Auth::id();

            // Contar mensajes no leídos donde el usuario es el destinatario
            $count = ChMessage::where('to_id', $userId)
                ->where('seen', 0)
                ->count();

            return response()->json([
                'success' => true,
                'count' => $count
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al contar mensajes',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
