<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PreventPrivateCaching
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if ($request->user() || $request->routeIs('logout') || $request->is('admin', 'admin/*', 'login/code')) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }
        return $response;
    }
}
