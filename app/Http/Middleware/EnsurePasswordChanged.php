<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();
        if (! $user || ! Schema::hasColumn('users', 'must_change_password')) {
            return $next($request);
        }

        if ((bool) $user->must_change_password) {
            if (
                $request->routeIs('password.force.*', 'logout', 'dokumen.verify')
                || $request->expectsJson()
            ) {
                return $next($request);
            }

            return redirect()->route('password.force.edit');
        }

        return $next($request);
    }
}
