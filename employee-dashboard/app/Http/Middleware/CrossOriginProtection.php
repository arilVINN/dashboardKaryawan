<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CrossOriginProtection
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $request->is('api/*')) {
            return $next($request);
        }

        $origin = $request->headers->get('Origin');
        $referer = $origin === null ? $request->headers->get('Referer') : null;
        $source = $origin ?? $referer;

        if ($source !== null) {
            $sourceHost = parse_url($source, PHP_URL_HOST);
            $sourcePort = parse_url($source, PHP_URL_PORT);
            $allowedHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: $request->getHost();
            $allowedPort = parse_url((string) config('app.url'), PHP_URL_PORT);
            $requestPort = $request->getPort();

            $hostMatches = is_string($sourceHost)
                && strcasecmp($sourceHost, $allowedHost) === 0;

            $portMatches = $sourcePort === null
                ? $allowedPort === null || (int) $allowedPort === $requestPort
                : (int) $sourcePort === $requestPort;

            if (! $hostMatches || ! $portMatches) {
                if ($request->expectsJson()) {
                    return new JsonResponse([
                        'success' => false,
                        'code' => 403,
                        'message' => 'Forbidden: cross-origin request ditolak.',
                        'data' => null,
                    ], 403);
                }

                abort(403, 'Cross-origin request ditolak.');
            }
        }

        return $next($request);
    }
}
