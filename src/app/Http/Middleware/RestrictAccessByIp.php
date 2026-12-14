<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictAccessByIp
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment(['local', 'testing'])) {
            return $next($request);
        }

        $ip = $request->ip();
        if (is_string($ip) && str_starts_with($ip, '::ffff:')) {
            $ip = substr($ip, 7);
        }

        if (! in_array($ip, config('access.allowed_ips', []), true)) {
            abort(403);
        }

        return $next($request);
    }
}
