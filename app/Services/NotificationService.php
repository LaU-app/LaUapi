<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Mesa;
use App\Models\User;
use App\Models\Post;
use App\Models\Comentario;
use App\Http\Controllers\Api\NotificationController; // Importación necesaria
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Crear notificación de follow
     */
    public function createFollowNotification(User $follower, User $followed)
    {
        // No crear notificación si te sigues a ti mismo
        if ($follower->id === $followed->id) {
            return null;
        }

        try {
            // === NUEVA LÓGICA ANTI-SPAM ===
            // Buscar si ya existe una notificación de Follow previa
            $existingNotification = Notification::where('user_id', $followed->id)
                ->where('from_user_id', $follower->id)
                ->where('type', Notification::TYPE_FOLLOW)
                ->first();

            if ($existingNotification) {
                $existingNotification->delete();
            }
            // ==============================

            // Crear notificación en la base de datos
            $notification = Notification::create([
                'user_id' => $followed->id,
                'from_user_id' => $follower->id,
                'type' => Notification::TYPE_FOLLOW,
                'data' => [
                    'follower_username' => $follower->username,
                    'follower_name' => $follower->name,
                    'follower_image' => $follower->imagen
                ]
            ]);


            // Enviar notificación push
            NotificationController::sendPushNotification(
                $followed->id,
                'Nuevo seguidor',
                "{$follower->name} empezó a seguirte",
                [
                    'type' => 'follow',
                    'user_id' => (string) $follower->id,
                    'notification_id' => (string) $notification->id
                ]
            );

            return $notification;
        } catch (\Exception $e) {
            Log::error('Error creating follow notification: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Invitación a una mesa de estudio. Volver a invitar a la misma mesa renueva el aviso, no lo repite.
     */
    public function createMesaNotification(User $de, User $para, Mesa $mesa): ?Notification
    {
        try {
            Notification::where('user_id', $para->id)->where('from_user_id', $de->id)->where('type', Notification::TYPE_MESA)->where('data->mesa', $mesa->codigo)->delete();
            $aviso = Notification::create(['user_id' => $para->id, 'from_user_id' => $de->id, 'type' => Notification::TYPE_MESA, 'data' => ['mesa' => $mesa->codigo, 'nombre' => $mesa->nombre]]);
            NotificationController::sendPushNotification($para->id, 'Te guardaron un lugar', "{$de->name} te invitó a estudiar en «{$mesa->nombre}»", ['type' => 'mesa', 'mesa' => $mesa->codigo, 'notification_id' => (string) $aviso->id]);

            return $aviso;
        } catch (\Exception $e) {
            Log::error('Error creating mesa notification: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Crear notificación de like
     */
    public function createLikeNotification(User $liker, Post $post)
    {
        // No crear notificación si el like es en tu propio post
        if ($liker->id === $post->user_id) {
            return null;
        }

        try {
            // === NUEVA LÓGICA ANTI-SPAM ===
            // Buscar si ya existe una notificación de Like de este usuario para este post
            $existingNotification = Notification::where('user_id', $post->user_id)
                ->where('from_user_id', $liker->id)
                ->where('type', Notification::TYPE_LIKE)
                ->where('post_id', $post->id)
                ->first();

            // Si ya existe, la eliminamos para no tener duplicados
            // (La nueva notificación aparecerá hasta arriba en el feed del usuario)
            if ($existingNotification) {
                $existingNotification->delete();
            }
            // ==============================

            // Crear notificación en la base de datos
            $notification = Notification::create([
                // ... (tu código actual se mantiene igual)
                'user_id' => $post->user_id,
                'from_user_id' => $liker->id,
                'type' => Notification::TYPE_LIKE,
                'post_id' => $post->id,
                'data' => [
                    'liker_username' => $liker->username,
                    'liker_name' => $liker->name,
                    'liker_image' => $liker->imagen,
                    'post_title' => $post->titulo ?? '',
                    'post_image' => $post->imagen ?? null
                ]
            ]);

            // Enviar notificación push
            // OPCIONAL: Podrías envolver esto en un "if (!$existingNotification)" 
            // si NO quieres que el celular suene otra vez por un re-like.
            NotificationController::sendPushNotification(
                $post->user_id,
                'Nuevo like',
                "{$liker->name} le dio like a tu publicación",
                [
                    'type' => 'like',
                    'post_id' => (string) $post->id,
                    'user_id' => (string) $liker->id,
                    'notification_id' => (string) $notification->id
                ]
            );

            return $notification;
        } catch (\Exception $e) {
            Log::error('Error creating like notification: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Crear notificación de comentario (Nivel superior)
     */
    public function createCommentNotification(User $commenter, Post $post, $commentText = null)
    {
        // No crear notificación si comentas tu propio post
        if ($commenter->id === $post->user_id) {
            return null;
        }

        try {
            $commentPreview = null;
            if ($commentText) {
                $commentPreview = \Illuminate\Support\Str::limit($commentText, 100);
            }

            // Crear notificación en la base de datos
            $notification = Notification::create([
                'user_id' => $post->user_id,
                'from_user_id' => $commenter->id,
                'type' => Notification::TYPE_COMMENT,
                'post_id' => $post->id,
                'data' => [
                    'commenter_username' => $commenter->username,
                    'commenter_name' => $commenter->name,
                    'commenter_image' => $commenter->imagen,
                    'post_title' => $post->titulo ?? '',
                    'post_image' => $post->imagen ?? null,
                    'comment_preview' => $commentPreview
                ]
            ]);

            // Enviar notificación push
            $pushBody = $commentPreview
                ? "{$commenter->name}: {$commentPreview}"
                : "{$commenter->name} comentó tu publicación";

            NotificationController::sendPushNotification(
                $post->user_id,
                'Nuevo comentario',
                $pushBody,
                [
                    'type' => 'comment',
                    'post_id' => (string) $post->id,
                    'user_id' => (string) $commenter->id,
                    'notification_id' => (string) $notification->id
                ]
            );

            return $notification;
        } catch (\Exception $e) {
            Log::error('Error creating comment notification: ' . $e->getMessage());
            return null;
        }
    }

    public function createMentionNotification(
        int $authorId,
        int $mentionedUserId,
        string $mentionableType,
        int|string $mentionableId
    ): ?Notification {
        if ($authorId === $mentionedUserId) {
            return null;
        }

        try {
            $author = User::find($authorId);

            if (!$author) {
                return null;
            }

            $notification = Notification::create([
                'user_id' => $mentionedUserId,
                'from_user_id' => $authorId,
                'type' => Notification::TYPE_MENTION,
                'post_id' => $mentionableType === 'post' ? $mentionableId : null,
                'data' => [
                    'mentionable_type' => $mentionableType,
                    'mentionable_id' => (string) $mentionableId,
                    'author_username' => $author->username,
                    'author_name' => $author->name,
                ],
            ]);

            NotificationController::sendPushNotification(
                $mentionedUserId,
                'Nueva mención',
                "{$author->name} te mencionó",
                [
                    'type' => Notification::TYPE_MENTION,
                    'mentionable_type' => $mentionableType,
                    'mentionable_id' => (string) $mentionableId,
                    'user_id' => (string) $authorId,
                    'notification_id' => (string) $notification->id,
                ]
            );

            return $notification;
        } catch (\Throwable $e) {
            Log::error('Error creating mention notification: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Crea una notificación en la base de datos y envía un Push Notification 
     * al autor del comentario padre cuando se recibe una respuesta (Reply).
     * @param User $sender Usuario que responde
     * @param Comentario $parentComment Comentario al que se está respondiendo
     * @param Comentario $newReply El nuevo comentario (la respuesta)
     * @param Post $post La publicación original
     */
    public function createUtilidadNotification(User $quien, Post|Comentario $contenido): ?Notification
    {
        if ($contenido->user_id === $quien->id) {
            return null;
        }

        try {
            $esRespuesta = $contenido instanceof Comentario;
            $postId = $esRespuesta ? $contenido->post_id : $contenido->id;
            // Quitar y volver a marcar no genera otro aviso.
            $previa = Notification::where('user_id', $contenido->user_id)->where('from_user_id', $quien->id)
                ->where('type', Notification::TYPE_UTILIDAD)->where('post_id', $postId)->get()
                ->first(fn ($n) => ($n->data['comentario_id'] ?? null) === ($esRespuesta ? $contenido->id : null));
            if ($previa) {
                return $previa;
            }

            $notification = Notification::create([
                'user_id' => $contenido->user_id,
                'from_user_id' => $quien->id,
                'type' => Notification::TYPE_UTILIDAD,
                'post_id' => $postId,
                'data' => ['comentario_id' => $esRespuesta ? $contenido->id : null, 'name' => $quien->name, 'username' => $quien->username],
            ]);

            NotificationController::sendPushNotification(
                $contenido->user_id,
                $esRespuesta ? 'Tu respuesta sirvió' : 'Tu publicación sirvió',
                $esRespuesta ? "A {$quien->name} le sirvió tu respuesta" : "A {$quien->name} le sirvió tu publicación",
                ['type' => 'comment', 'post_id' => (string) $postId, 'user_id' => (string) $quien->id, 'notification_id' => (string) $notification->id]
            );

            return $notification;
        } catch (\Throwable $e) {
            Log::error('Error creating utilidad notification: '.$e->getMessage());

            return null;
        }
    }

    public function createCommentReplyNotification(User $sender, Comentario $parentComment, Comentario $newReply, Post $post): ?Notification
    {
        try {
            // 1. Determinar el destinatario (autor del comentario padre)
            $recipient = $parentComment->user;

            if (!$recipient || $recipient->id === $sender->id) {
                return null;
            }

            $commentPreview = \Illuminate\Support\Str::limit($newReply->comentario, 80);
                
            // 2. Crear notificación en la base de datos
            $notification = Notification::create([
                'user_id' => $recipient->id,
                'from_user_id' => $sender->id,
                'type' => 'reply_comment', // Nuevo tipo para diferenciar
                'post_id' => $post->id,
                'data' => [
                    'sender_username' => $sender->username,
                    'sender_name' => $sender->name,
                    'sender_image' => $sender->imagen,
                    'post_id' => (string) $post->id,
                    'parent_comment_id' => (string) $parentComment->id, 
                    'reply_id' => (string) $newReply->id,
                    'comment_preview' => $commentPreview
                ]
            ]);

            // 3. Enviar notificación push
            $pushBody = "{$sender->name} respondió tu comentario: \"{$commentPreview}\"";
            
            NotificationController::sendPushNotification(
                $recipient->id, // ID del destinatario
                'Nueva Respuesta',
                $pushBody,
                [
                    'type' => 'reply_comment', // Tipo para la app
                    'post_id' => (string) $post->id,
                    'user_id' => (string) $sender->id,
                    'notification_id' => (string) $notification->id
                ]
            );

            return $notification;
        } catch (\Exception $e) {
            Log::error('Error creating comment reply notification: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Marcar todas las notificaciones como leídas para un usuario
     */
    public function markAllAsRead(User $user)
    {
        return $user->unreadNotifications()->update(['read_at' => now()]);
    }

    /**
     * Eliminar notificaciones antiguas (más de X días)
     */
    public function cleanOldNotifications($days = 30)
    {
        return Notification::where('created_at', '<', now()->subDays($days))->delete();
    }

    /**
     * Obtener conteo de notificaciones no leídas
     */
    public function getUnreadCount(User $user)
    {
        return $user->unreadNotifications()->count();
    }
}