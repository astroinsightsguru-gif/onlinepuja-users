<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Refuse URL/body credentials on sensitive Manager integrations. */
class RequireManagerAuthHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) return $next($request);

        $authorization = (string) $request->header('Authorization', '');
        $hasBearer = preg_match('/^Bearer\s+\S+$/i', trim($authorization)) === 1;
        $hasManagerHeader = trim((string) $request->header('X-Manager-Token', '')) !== '';
        if (!$hasBearer && !$hasManagerHeader) {
            return response()->json(['success' => false, 'message' => 'Use the authenticated Manager session; URL and request-body tokens are not accepted.'], 401);
        }

        return $next($request);
    }
}
