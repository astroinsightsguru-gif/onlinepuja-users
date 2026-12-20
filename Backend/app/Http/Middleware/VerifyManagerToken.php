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

        // 2. Extract Bearer token from Authorization header or X-Manager-Token
        $authHeader = $request->header('Authorization', '');
        $token = null;

        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
        } elseif ($request->header('X-Manager-Token')) {
            $token = trim($request->header('X-Manager-Token'));
        }

        if (empty($token)) {
            return response()->json([
                'status' => 401,
                'success' => false,
                'message' => 'Unauthorized: Manager authentication token required.',
            ], 401);
        }

        // 3. Fast-path: multi-device cached session token (with live teammember active check)
        $cachedSession = Cache::get("manager_token:{$token}");
        if (is_array($cachedSession) && !empty($cachedSession['role'])) {
            if (!empty($cachedSession['team_member_id'])) {
                $tmActive = DB::table('teammember')
                    ->where('id', $cachedSession['team_member_id'])
                    ->where('isDelete', 0)
                    ->where('isActive', 1)
                    ->exists();
                if (!$tmActive) {
                    Cache::forget("manager_token:{$token}");
                    DB::table('manager_sessions')->where('token_hash', hash('sha256', $token))->delete();
                    return response()->json(['status' => 403, 'success' => false, 'message' => 'Access revoked: Team member suspended or removed.'], 403);
                }
            }
            $role = strtoupper((string) $cachedSession['role']);
            if (in_array($role, ['SUPERADMIN', 'ADMIN', 'MANAGER', 'STAFF', 'PARTNER']) || !empty($cachedSession['team_member_id'])) {
                Cache::put("manager_token:{$token}", $cachedSession, now()->addDays(90));
                $request->attributes->set('manager_session', $cachedSession);
                return $next($request);
            }
        }

        // 4. Persistent DB session lookup (survives cache:clear / optimize:clear / multi-device)
        if (DB::getSchemaBuilder()->hasTable('manager_sessions')) {
            $sessionRow = DB::table('manager_sessions')
                ->where('token_hash', hash('sha256', $token))
                ->where('expires_at', '>', now())
                ->first();

            if ($sessionRow) {
                $sessionPayload = [
                    'team_member_id' => $sessionRow->team_member_id,
                    'user_id' => $sessionRow->user_id,
                    'email' => $sessionRow->email,
                    'role' => $sessionRow->role,
                ];
                Cache::put("manager_token:{$token}", $sessionPayload, now()->addDays(90));
                $request->attributes->set('manager_session', $sessionPayload);
                return $next($request);
            }
        }

        // 5. Legacy fallback: Validate token against active users table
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
