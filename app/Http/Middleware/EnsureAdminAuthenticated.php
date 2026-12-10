<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('admin')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi admin berakhir.'], 401);
            }

            return redirect()->route('admin.login');
        }

        $admin = Auth::guard('admin')->user();
        if ($admin && $admin->isBlockedOrInactive()) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun admin tidak aktif.'], 403);
            }

            return redirect()->route('admin.login')->with('error', 'Akun admin ini sedang dinonaktifkan.');
        }

        return $next($request);
    }
}
