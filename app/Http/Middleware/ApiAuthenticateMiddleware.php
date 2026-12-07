<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiAuthenticateMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return $next($request);
        }

        if ($request->getUser() !== null) {
            $failed = Auth::onceBasic('email');
            if ($failed === null && Auth::check()) {
                return $next($request);
            }
        }

        return response()->json([
            'message' => 'Unauthenticated. Gunakan session login atau HTTP Basic Auth (email & password).',
        ], 401);
    }
}
