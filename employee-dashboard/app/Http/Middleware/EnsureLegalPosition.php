<?php

namespace App\Http\Middleware;

use App\Models\User2;
use Closure;
use Illuminate\Http\Request;

class EnsureLegalPosition
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        // Direktors have super-admin access to every module (see CheckRole).
        if ($user instanceof User2 && $user->isDirektur()) {
            return $next($request);
        }

        if ($user instanceof User2 && $user->karyawan?->isLegal()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Forbidden. Akses ditolak.'], 403);
        }

        return redirect()->back(fallback: url('/'))
            ->with('forbidden', 'Akses ditolak. Halaman ini khusus Legal.');
    }
}
