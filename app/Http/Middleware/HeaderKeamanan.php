<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Header dasar: cegah web disisipkan di iframe (clickjacking), tebakan tipe berkas, dan bocornya URL. */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);
        $res->headers->set('X-Frame-Options', 'DENY');
        $res->headers->set('X-Content-Type-Options', 'nosniff');
        $res->headers->set('Referrer-Policy', 'same-origin');
        $res->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $res->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $res;
    }
}
