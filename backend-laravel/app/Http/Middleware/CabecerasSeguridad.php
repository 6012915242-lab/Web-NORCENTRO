<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CabecerasSeguridad
{
    public function handle(Request $solicitud, Closure $siguiente): Response
    {
        $respuesta = $siguiente($solicitud);
        $respuesta->headers->set('X-Frame-Options', 'DENY');
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $respuesta->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $respuesta->headers->set(
            'Content-Security-Policy',
            "frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'"
        );
        $respuesta->headers->remove('X-Powered-By');

        if ($solicitud->is('api/*')) {
            $respuesta->headers->set('Cache-Control', 'no-store, private');
        }

        if ($solicitud->isSecure()) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $respuesta;
    }
}
