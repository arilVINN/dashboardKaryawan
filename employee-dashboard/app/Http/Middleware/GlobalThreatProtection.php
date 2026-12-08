<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GlobalThreatProtection
{
    public function handle(Request $request, Closure $next): Response
    {
        $payload = $request->all();

        foreach ($this->flatten($payload) as $value) {
            if (! is_string($value) || $value === '') {
                continue;
            }

            $decoded = $this->decode($value);

            if ($this->containsXss($decoded)) {
                return $this->reject($request, 'Payload tidak aman: kode HTML atau XSS terdeteksi.');
            }

            if ($this->containsSqlInjection($decoded)) {
                return $this->reject($request, 'Payload tidak aman: pola SQL injection terdeteksi.');
            }
        }

        return $next($request);
    }

    private function flatten(array $values): array
    {
        $flattened = [];

        foreach ($values as $value) {
            if (is_array($value)) {
                $flattened = [...$flattened, ...$this->flatten($value)];
            } elseif (is_string($value)) {
                $flattened[] = $value;
            }
        }

        return $flattened;
    }

    private function decode(string $value): string
    {
        $decoded = $value;

        for ($i = 0; $i < 3; $i++) {
            $next = html_entity_decode(rawurldecode($decoded), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($next === $decoded) {
                break;
            }
            $decoded = $next;
        }

        return strtolower(preg_replace('/[\x00-\x20]+/', ' ', $decoded) ?? $decoded);
    }

    private function containsXss(string $value): bool
    {
        return preg_match(
            '/<\s*(script|iframe|object|embed|svg|math|link|meta)\b|javascript\s*:|vbscript\s*:|data\s*:\s*text\/html|on[a-z]+\s*=|style\s*=.*expression\s*\(/i',
            $value
        ) === 1;
    }

    private function containsSqlInjection(string $value): bool
    {
        return preg_match(
            '/\b(union\s+(all\s+)?select)\b|\b(drop\s+table|alter\s+table|truncate\s+table|delete\s+from|insert\s+into|update\s+\w+\s+set)\b|([\'"]\s*(or|and)\s+[\'"]?\w+[\'"]?\s*=\s*[\'"]?\w+)|(--|\/\*|\*\/|;\s*(select|insert|update|delete|drop|alter|truncate)\b)/i',
            $value
        ) === 1;
    }

    private function reject(Request $request, string $message): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return new JsonResponse([
                'success' => false,
                'code' => 422,
                'message' => 'Validation Failed',
                'data' => [
                    'payload' => [$message],
                ],
                'errors' => [
                    'payload' => [$message],
                ],
            ], 422);
        }

        return back()->withInput($request->except(['password', 'password_confirmation']))
            ->withErrors(['payload' => $message]);
    }
}
