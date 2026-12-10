<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperadmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();
        abort_if(! $admin || ! $admin->isSuperadmin(), 403, 'Aksi ini hanya tersedia untuk Superadmin.');

        return $next($request);
    }
}
