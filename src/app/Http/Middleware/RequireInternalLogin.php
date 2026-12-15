<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireInternalLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment(['local', 'testing']) && ! config('internal_access.password_hash')) {
            return $next($request);
        }

        if (! $request->session()->get('internal_authenticated', false)) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
