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
            $sourceOrigin = $this->origin($source);
            $requestOrigin = $this->origin($request->getSchemeAndHttpHost());

            if ($sourceOrigin === null || $sourceOrigin !== $requestOrigin) {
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

    private function origin(string $url): ?string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = $parts['port'] ?? match ($scheme) {
            'http' => 80,
            'https' => 443,
            default => null,
        };

        if ($port === null) {
            return null;
        }

        return $scheme.'://'.$host.':'.$port;
    }
}
