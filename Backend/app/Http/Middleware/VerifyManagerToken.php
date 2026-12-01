<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class VerifyManagerToken
{
    /**
     * Handle an incoming request.
     * Validates that the request has a valid Manager Session Token or Admin session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Check if user is authenticated via standard admin web session (e.g., Marketing Cockpit UI)
        if (Auth::guard('web')->check()) {
            return $next($request);
        }

        // 2. Extract Bearer token from Authorization header or X-Manager-Token or query parameter
        $authHeader = $request->header('Authorization', '');
        $token = null;

        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
        } elseif ($request->header('X-Manager-Token')) {
            $token = trim($request->header('X-Manager-Token'));
        } elseif ($request->input('manager_token')) {
            $token = trim($request->input('manager_token'));
        }

        if (empty($token)) {
            return response()->json([
                'status' => 401,
                'success' => false,
                'message' => 'Unauthorized: Manager authentication token required.',
            ], 401);
        }

        // 3. Validate multi-device cached session token (prevents one device login from kicking out another)
        $cachedSession = Cache::get("manager_token:{$token}");
        if (is_array($cachedSession) && !empty($cachedSession['role'])) {
            $role = strtoupper((string) $cachedSession['role']);
            if (in_array($role, ['SUPERADMIN', 'ADMIN', 'MANAGER', 'STAFF', 'PARTNER']) || !empty($cachedSession['team_member_id'])) {
                $request->attributes->set('manager_session', $cachedSession);
                return $next($request);
            }
        }

        // 4. Fallback: Validate token against users table
        $user = DB::table('users')
            ->where('token', $token)
            ->where('isDelete', 0)
            ->first();

        if ($user) {
            $role = strtoupper($user->userRoleName ?? '');
            if (in_array($role, ['SUPERADMIN', 'ADMIN', 'MANAGER', 'STAFF', 'PARTNER'])) {
                $request->attributes->set('manager_user', $user);
                return $next($request);
            }
        }

        return response()->json([
            'status' => 403,
            'success' => false,
            'message' => 'Forbidden: Invalid or expired manager session token.',
        ], 403);
    }
}
