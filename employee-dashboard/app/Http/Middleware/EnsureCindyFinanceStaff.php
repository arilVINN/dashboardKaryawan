<?php

namespace App\Http\Middleware;

use App\Models\User2;
use Closure;
use Illuminate\Http\Request;

class EnsureCindyFinanceStaff
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if (! $user instanceof User2) {
            return redirect()->route('login');
        }

        $isCindy = strtolower(trim((string) $user->username)) === 'cindy';

        if (! $isCindy) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Forbidden.',
                ], 403);
            }

            return redirect()->route($user->hasRole('kadiv') ? 'kadiv.dashboard' : 'dashboard')
                ->with('forbidden', 'Akses keuangan divisi tidak tersedia untuk akun ini.');
        }

        return $next($request);
    }
}
