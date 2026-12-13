<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\VerificationCodeMail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailVerificationController extends Controller
{
    private const CODE_TTL_MINUTES        = 10; // vigencia del código
    private const RESEND_COOLDOWN_SECONDS = 60; // espera entre reenvíos
    private const MAX_ATTEMPTS            = 5;  // intentos fallidos por código

    /**
     * POST /api/auth/email/send-code
     * Genera un código de 6 dígitos y lo envía al correo del usuario autenticado.
     * Sirve también para "reenviar código".
     */
    public function sendCode(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return response()->json([
                'message'  => 'Tu correo ya está verificado.',
                'verified' => true,
            ]);
        }

        // Cooldown entre envíos
        $lastSent = Cache::get($this->cooldownKey($user->id));
        if ($lastSent) {
            $retryAfter = self::RESEND_COOLDOWN_SECONDS - (now()->timestamp - $lastSent);
            if ($retryAfter > 0) {
                return response()->json([
                    'message'     => "Espera {$retryAfter} segundos para solicitar otro código.",
                    'retry_after' => $retryAfter,
                ], 429);
            }
        }

        $code      = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::CODE_TTL_MINUTES);

        // Guardamos solo el hash del código (nunca el código en claro)
        Cache::put($this->codeKey($user->id), [
            'hash'       => Hash::make($code),
            'attempts'   => 0,
            'expires_at' => $expiresAt->timestamp,
        ], $expiresAt);

        try {
            Mail::to($user->email)->send(
                new VerificationCodeMail($user, $code, self::CODE_TTL_MINUTES)
            );
        } catch (\Throwable $e) {
            Log::error('Error enviando código de verificación', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
            Cache::forget($this->codeKey($user->id));

            return response()->json([
                'message' => 'No se pudo enviar el correo. Intenta de nuevo en unos minutos.',
            ], 500);
        }

        Cache::put(
            $this->cooldownKey($user->id),
            now()->timestamp,
            now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)
        );

        return response()->json([
            'message'            => 'Te enviamos un código de verificación a tu correo.',
            'expires_in_minutes' => self::CODE_TTL_MINUTES,
            'resend_after'       => self::RESEND_COOLDOWN_SECONDS,
        ]);
    }

    /**
     * POST /api/auth/email/verify-code
     * Body: { "code": "123456" }
     */
    public function verifyCode(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Ingresa el código de verificación.',
            'code.digits'   => 'El código debe tener 6 dígitos.',
        ]);

        $user = $request->user();

        if ($user->email_verified_at) {
            return response()->json([
                'message'  => 'Tu correo ya está verificado.',
                'verified' => true,
                'user'     => $user,
            ]);
        }

        $key  = $this->codeKey($user->id);
        $data = Cache::get($key);

        if (!$data) {
            return response()->json([
                'message' => 'El código expiró o no existe. Solicita uno nuevo.',
                'expired' => true,
            ], 422);
        }

        if ($data['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return response()->json([
                'message' => 'Demasiados intentos fallidos. Solicita un nuevo código.',
                'expired' => true,
            ], 429);
        }

        if (!Hash::check($request->code, $data['hash'])) {
            $data['attempts']++;
            Cache::put($key, $data, Carbon::createFromTimestamp($data['expires_at']));

            $left = self::MAX_ATTEMPTS - $data['attempts'];

            return response()->json([
                'message'            => 'Código incorrecto.',
                'attempts_remaining' => $left,
            ], 422);
        }

        // Código correcto
        $user->forceFill(['email_verified_at' => now()])->save();
        Cache::forget($key);
        Cache::forget($this->cooldownKey($user->id));

        return response()->json([
            'message'  => '¡Correo verificado correctamente!',
            'verified' => true,
            'user'     => $user->fresh(),
        ]);
    }

    private function codeKey(int $userId): string
    {
        return "email_verification:code:{$userId}";
    }

    private function cooldownKey(int $userId): string
    {
        return "email_verification:cooldown:{$userId}";
    }
}