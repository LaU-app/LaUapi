<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerifiedByCode
{
    /**
     * Bloquea el acceso a usuarios cuyo correo aún no fue verificado.
     * El front detecta el 403 con "verified: false" y redirige a /verify-email.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->email_verified_at) {
            return response()->json([
                'success'  => false,
                'message'  => 'Debes verificar tu correo para continuar.',
                'verified' => false,
            ], 403);
        }

        return $next($request);
    }
}