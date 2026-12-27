<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mesa;
use App\Models\User;
use Illuminate\Http\Request;
use Pusher\Pusher;

/** Firma la entrada a un canal privado: el propio de estudio, o el de una mesa donde la persona está sentada. */
class RealtimeAuthController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'socket_id' => ['required', 'string', 'max:100'],
            'channel_name' => ['required', 'string', fn (string $atributo, string $canal, \Closure $fail) => $this->puedeEntrar($request->user(), $canal) || $fail('No podés entrar a ese canal.')],
        ]);
        $pusher = new Pusher(
            config('chatify.pusher.key'),
            config('chatify.pusher.secret'),
            config('chatify.pusher.app_id'),
            config('chatify.pusher.options'),
        );
        $auth = $pusher->socket_auth($data['channel_name'], $data['socket_id']);

        return response()->json(json_decode($auth, true, flags: JSON_THROW_ON_ERROR));
    }

    private function puedeEntrar(User $user, string $canal): bool
    {
        if (preg_match('/^private-mesa\.([A-Z0-9]{6})$/D', $canal, $m)) {
            return Mesa::where('codigo', $m[1])->whereHas('sentados', fn ($q) => $q->where('user_id', $user->id))->exists();
        }

        return $canal === "private-study.{$user->id}";
    }
}
