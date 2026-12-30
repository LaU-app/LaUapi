<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class RecuperacionController extends Controller
{
    private const INTENTOS = 5;

    public function solicitar(Request $request): JsonResponse
    {
        $email = mb_strtolower($request->validate(['email' => 'required|email|max:255'])['email']);
        $minutos = (int) config('foro.recuperacion_minutos', 15);
        $user = User::where('email', $email)->first();

        if ($user) {
            $codigo  = (string) random_int(100000, 999999);
            $emitido = now();
            $expira  = $emitido->copy()->addMinutes($minutos);

            Cache::put(
                $this->llave($email),
                ['hash' => Hash::make($codigo), 'intentos' => 0],
                $expira
            );

            try {
                $datosVista = [
                    'codigo'  => $codigo,
                    'email'   => $user->email,
                    'nombre'  => $user->name ?? $user->nombre ?? 'estudiante',
                    'minutos' => $minutos,
                    'emitido' => $emitido->format('d M, g:i a'),
                    'expira'  => $expira->format('g:i a'),
                ];

                // Cambia 'emails.codigo' a 'emails.password-reset-code' cuando confirmes que la vista existe y compila
                Mail::send(
                    'emails.codigo',
                    $datosVista,
                    fn ($m) => $m->to($user->email)->subject('Tu código para volver a LaU')
                );
            } catch (\Throwable $e) {
                report($e);

                return response()->json([
                    'success' => false,
                    'message' => 'No pudimos enviar el correo. Probá de nuevo en unos minutos.',
                    'debug'   => config('app.debug') ? $e->getMessage() : null,
                ], 503);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Si ese correo tiene cuenta, te mandamos un código. Vence en ' . $minutos . ' minutos.',
        ]);
    }

    public function restablecer(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email'    => 'required|email',
            'codigo'   => 'required|digits:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $email = mb_strtolower($datos['email']);
        $minutos = (int) config('foro.recuperacion_minutos', 15);
        $guardado = Cache::get($this->llave($email));
        $user = User::where('email', $email)->first();

        if (! $guardado || ! $user || $guardado['intentos'] >= self::INTENTOS || ! Hash::check($datos['codigo'], $guardado['hash'])) {
            if ($guardado) {
                Cache::put(
                    $this->llave($email),
                    ['hash' => $guardado['hash'], 'intentos' => $guardado['intentos'] + 1],
                    now()->addMinutes($minutos)
                );
            }

            return response()->json([
                'success' => false,
                'message' => 'El código no es válido o ya venció. Pedí uno nuevo.',
            ], 422);
        }

        Cache::forget($this->llave($email));
        $user->forceFill(['password' => Hash::make($datos['password'])])->save();
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Listo, ya podés entrar con tu contraseña nueva.',
        ]);
    }

    private function llave(string $email): string
    {
        return 'recuperacion:' . sha1($email);
    }
}
