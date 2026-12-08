<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        $viteDevSource = config('app.env') === 'local' ? ' http://127.0.0.1:5173' : '';
        $viteDevSocket = config('app.env') === 'local' ? ' ws://127.0.0.1:5173' : '';

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; "
            ."base-uri 'none'; "
            ."object-src 'none'; "
            ."frame-ancestors 'none'; "
            ."form-action 'self'; "
            ."img-src 'self' data: blob:{$viteDevSource}; "
            ."font-src 'self' data: https://fonts.bunny.net{$viteDevSource}; "
            ."style-src 'self' 'unsafe-inline' https://fonts.bunny.net{$viteDevSource}; "
            ."script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net{$viteDevSource}; "
            ."connect-src 'self'{$viteDevSource}{$viteDevSocket}"
        );

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
