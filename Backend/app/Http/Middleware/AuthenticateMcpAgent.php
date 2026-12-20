<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMcpAgent
{
    private const TOOL_SCOPES = [
        'growth_overview' => 'growth.read',
        'list_open_seo_issues' => 'growth.read',
        'list_content_plans' => 'growth.read',
        'preview_festival_campaign' => 'growth.preview',
        'list_backend_files' => 'code.read',
        'search_backend_code' => 'code.read',
        'read_backend_file' => 'code.read',
        'integration_catalog' => 'integrations.read',
        'propose_code_change' => 'code.propose',
        'get_code_proposal' => 'code.read',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $bearer = (string) $request->bearerToken();
        if (! str_starts_with($bearer, 'opmcp_') && ! str_starts_with($bearer, 'opmca_')) {
            return $this->unauthorized($request);
        }

        $token = DB::table('mcp_agent_tokens')
            ->where('token_hash', hash('sha256', $bearer))
            ->whereNull('revoked_at')
            ->first();

        if (! $token || ($token->expires_at && now()->greaterThanOrEqualTo($token->expires_at))) {
            return $this->unauthorized($request);
        }

        $scopes = json_decode((string) $token->scopes, true) ?: [];
        if (! is_array($scopes) || ! $this->requestScopesAllowed($request, $scopes)) {
            $metadataPath = $request->is('api/mcp/dev')
                ? 'https://onlinepuja.live/.well-known/oauth-protected-resource/api/mcp/dev'
                : 'https://onlinepuja.live/.well-known/oauth-protected-resource/api/mcp';
            return response()->json(['error' => 'The agent token lacks permission for this MCP operation.'], 403, [
                'WWW-Authenticate' => 'Bearer error="insufficient_scope", resource_metadata="'.$metadataPath.'"',
            ]);
        }

        $request->attributes->set('mcp_agent_token', $token);
        $request->attributes->set('mcp_client_name', $this->clientName($request));
        DB::table('mcp_agent_tokens')->where('id', $token->id)->update([
            'last_used_at' => now(),
            'updated_at' => now(),
        ]);

        return $next($request);
    }

    private function requestScopesAllowed(Request $request, array $scopes): bool
    {
        $readScope = $request->is('api/mcp/dev') ? 'code.read' : 'growth.read';
        $decoded = json_decode($request->getContent(), true);
        $messages = is_array($decoded) && array_is_list($decoded) ? $decoded : [$decoded];

        foreach ($messages as $message) {
            if (! is_array($message) || ($message['method'] ?? null) !== 'tools/call') {
                continue;
            }

            $name = $message['params']['name'] ?? '';
            $requiredScope = self::TOOL_SCOPES[$name] ?? $readScope;
            if (! in_array($requiredScope, $scopes, true)) {
                return false;
            }
        }

        // Tool discovery is allowed to any client with a read scope for this surface.
        if ($request->is('api/mcp/dev')) {
            return in_array('code.read', $scopes, true) || in_array('integrations.read', $scopes, true);
        }

        return in_array($readScope, $scopes, true);
    }

    private function clientName(Request $request): ?string
    {
        $decoded = json_decode($request->getContent(), true);
        $messages = is_array($decoded) && array_is_list($decoded) ? $decoded : [$decoded];
        foreach ($messages as $message) {
            if (($message['method'] ?? null) === 'initialize') {
                $name = $message['params']['clientInfo']['name'] ?? null;
                return is_string($name) ? mb_substr($name, 0, 120) : null;
            }
        }

        return null;
    }

    private function unauthorized(Request $request): Response
    {
        $metadataPath = $request->is('api/mcp/dev')
            ? 'https://onlinepuja.live/.well-known/oauth-protected-resource/api/mcp/dev'
            : 'https://onlinepuja.live/.well-known/oauth-protected-resource/api/mcp';
        return response()->json(['error' => 'A valid MCP agent bearer token is required.'], 401, [
            'WWW-Authenticate' => 'Bearer resource_metadata="'.$metadataPath.'"',
        ]);
    }
}
