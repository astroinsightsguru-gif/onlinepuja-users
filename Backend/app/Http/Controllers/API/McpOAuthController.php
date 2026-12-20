<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class McpOAuthController
{
    public function token(Request $request): JsonResponse
    {
        $grantType = (string) $request->input('grant_type');
        if (! in_array($grantType, ['client_credentials', 'authorization_code', 'refresh_token'], true)) {
            return $this->oauthError('unsupported_grant_type', 'The requested OAuth grant type is not supported.', 400);
        }

        [$clientId, $clientSecret] = $this->credentials($request);
        if (! $clientId || ! $clientSecret) {
            return $this->oauthError('invalid_client', 'Client authentication is required.', 401)
                ->header('WWW-Authenticate', 'Basic realm="OnlinePuja MCP"');
        }

        $client = DB::table('mcp_oauth_clients')
            ->where('client_id', $clientId)
            ->whereNull('revoked_at')
            ->first();

        if (! $client || ! hash_equals((string) $client->client_secret_hash, hash('sha256', $clientSecret))) {
            return $this->oauthError('invalid_client', 'Client authentication failed.', 401)
                ->header('WWW-Authenticate', 'Basic realm="OnlinePuja MCP"');
        }

        if ($grantType === 'authorization_code') {
            return $this->exchangeAuthorizationCode($request, $client);
        }
        if ($grantType === 'refresh_token') {
            return $this->refreshAccessToken($request, $client);
        }

        $clientScopes = json_decode((string) $client->scopes, true) ?: [];
        $requestedScopes = preg_split('/\s+/', trim((string) $request->input('scope', ''))) ?: [];
        $scopes = $requestedScopes === [''] ? $clientScopes : array_values(array_unique($requestedScopes));
        $allowedScopes = ['growth.read', 'growth.preview', 'code.read', 'code.propose', 'integrations.read'];

        if (! $scopes || array_diff($scopes, $allowedScopes) || array_diff($scopes, $clientScopes) || ! $this->scopeDependenciesValid($scopes)) {
            return $this->oauthError('invalid_scope', 'Requested scopes exceed this client’s permissions.', 400);
        }

        $plainToken = 'opmca_'.Str::random(64);
        $now = now();
        DB::table('mcp_agent_tokens')->insert([
            'oauth_client_id' => $client->id,
            'name' => 'OAuth: '.mb_substr((string) $client->name, 0, 100),
            'token_hash' => hash('sha256', $plainToken),
            'scopes' => json_encode($scopes, JSON_THROW_ON_ERROR),
            'last_used_at' => null,
            'expires_at' => $now->copy()->addHour(),
            'revoked_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json([
            'access_token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'scope' => implode(' ', $scopes),
        ], 200, [
            'Cache-Control' => 'no-store',
            'Pragma' => 'no-cache',
        ]);
    }

    public function authorize(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        if ($request->input('response_type') !== 'code') {
            return response('Only the OAuth authorization-code flow is supported.', 400);
        }

        $clientId = (string) $request->input('client_id', '');
        $redirectUri = (string) $request->input('redirect_uri', '');
        $challenge = (string) $request->input('code_challenge', '');
        $state = $request->input('state');
        if ($state !== null && (! is_string($state) || strlen($state) > 8192)) {
            return response('The OAuth state parameter is invalid or too large.', 400);
        }
        if ($request->input('code_challenge_method') !== 'S256' || ! preg_match('/^[A-Za-z0-9_-]{43}$/', $challenge)) {
            return response('A valid PKCE S256 challenge is required.', 400);
        }

        $client = DB::table('mcp_oauth_clients')->where('client_id', $clientId)->whereNull('revoked_at')->first();
        $redirectAllowed = $client && (
            (is_string($client->redirect_uri) && $client->redirect_uri !== '' && hash_equals($client->redirect_uri, $redirectUri))
            || ((! is_string($client->redirect_uri) || $client->redirect_uri === '') && $this->isGoogleRedirectUri($redirectUri))
        );
        if (! $client || ! $redirectAllowed) {
            return response('This OAuth client or redirect URI is not registered.', 400);
        }

        $registeredScopes = json_decode((string) $client->scopes, true) ?: [];
        $requested = preg_split('/\s+/', trim((string) $request->input('scope', ''))) ?: [];
        $scopes = $requested === [''] ? $registeredScopes : array_values(array_unique($requested));
        $developerScopes = ['code.read', 'code.propose', 'integrations.read'];
        $resource = (string) $request->input('resource', 'https://onlinepuja.live/api/mcp/dev');
        if ($resource === 'https://onlinepuja.live/api/mcp/dev') {
            $surfaceScopes = $developerScopes;
        } elseif ($resource === 'https://onlinepuja.live/api/mcp') {
            $surfaceScopes = ['growth.read', 'growth.preview'];
        } else {
            return response('The requested MCP resource is not supported.', 400);
        }

        if (! $scopes || array_diff($scopes, $registeredScopes) || array_diff($scopes, $surfaceScopes) || ! $this->scopeDependenciesValid($scopes)) {
            return response('The requested OAuth scopes are not registered for this client and MCP resource.', 400);
        }

        if (! Auth::guard('web')->check()) {
            return redirect()->guest('/admin/login');
        }

        $authorizationCode = 'opcode_'.Str::random(64);
        DB::table('mcp_oauth_codes')->insert([
            'oauth_client_id' => $client->id,
            'code_hash' => hash('sha256', $authorizationCode),
            'redirect_uri' => $redirectUri,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'scopes' => json_encode($scopes, JSON_THROW_ON_ERROR),
            'state' => $state,
            'expires_at' => now()->addMinutes(10),
            'used_at' => null,
            'approved_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->view('mcp.oauth-consent', [
            'clientName' => $client->name,
            'scopes' => $scopes,
            'authorizationCode' => $authorizationCode,
        ]);
    }

    public function approveAuthorization(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless(Auth::guard('web')->check(), 401);
        $authorizationCode = (string) $request->input('code', '');
        $decision = (string) $request->input('decision', 'deny');
        $hash = hash('sha256', $authorizationCode);

        $authorization = DB::transaction(function () use ($hash, $decision) {
            $row = DB::table('mcp_oauth_codes')->where('code_hash', $hash)->lockForUpdate()->first();
            if (! $row || $row->used_at || now()->greaterThanOrEqualTo($row->expires_at)) {
                return null;
            }
            $client = DB::table('mcp_oauth_clients')->where('id', $row->oauth_client_id)->whereNull('revoked_at')->first();
            if (! $client) {
                return null;
            }
            if ($decision === 'approve') {
                // A repeated browser submission must return the same pending code, not fail.
                if (! $row->approved_at) {
                    DB::table('mcp_oauth_codes')->where('id', $row->id)->update(['approved_at' => now(), 'updated_at' => now()]);
                }
                return ['authorization' => $row, 'client' => $client, 'approved' => true];
            }

            // Denial consumes the code so the hidden form value can never be exchanged.
            if ($row->approved_at) {
                return null;
            }
            DB::table('mcp_oauth_codes')->where('id', $row->id)->update(['used_at' => now(), 'updated_at' => now()]);
            return ['authorization' => $row, 'client' => $client, 'approved' => false];
        });

        if (! $authorization) {
            return response('This OAuth request has expired or was already completed. Start a new connection in Gemini.', 400);
        }

        $row = $authorization['authorization'];
        $params = $authorization['approved']
            ? ['code' => $authorizationCode]
            : ['error' => 'access_denied'];
        if ($row->state !== null) {
            $params['state'] = (string) $row->state;
        }
        $separator = str_contains($row->redirect_uri, '?') ? '&' : '?';
        // Some MCP clients' embedded browsers leave the consent POST on-page when
        // following a cross-origin 303. Use a same-origin HTML response and let the
        // browser navigate to the registered callback as a top-level GET instead.
        $callbackUrl = $row->redirect_uri.$separator.http_build_query($params);
        return response()->view('mcp.oauth-redirect', ['callbackUrl' => $callbackUrl]);
    }

    private function exchangeAuthorizationCode(Request $request, object $client): JsonResponse
    {
        $code = (string) $request->input('code', '');
        $redirectUri = (string) $request->input('redirect_uri', '');
        $verifier = (string) $request->input('code_verifier', '');
        if (! preg_match('/^[A-Za-z0-9._~-]{43,128}$/', $verifier)) {
            return $this->oauthError('invalid_grant', 'A valid PKCE verifier is required.', 400);
        }
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return DB::transaction(function () use ($request, $client, $code, $redirectUri, $challenge) {
            $row = DB::table('mcp_oauth_codes')->where('code_hash', hash('sha256', $code))->lockForUpdate()->first();
            if (! $row || (int) $row->oauth_client_id !== (int) $client->id || ! $row->approved_at || $row->used_at
                || now()->greaterThanOrEqualTo($row->expires_at) || ! hash_equals((string) $row->redirect_uri, $redirectUri)
                || ! hash_equals((string) $row->code_challenge, $challenge)) {
                return $this->oauthError('invalid_grant', 'The authorization code or PKCE verification is invalid.', 400);
            }
            DB::table('mcp_oauth_codes')->where('id', $row->id)->update(['used_at' => now(), 'updated_at' => now()]);
            return $this->issueAuthorizationTokens($client, json_decode((string) $row->scopes, true) ?: []);
        });
    }

    private function refreshAccessToken(Request $request, object $client): JsonResponse
    {
        $refreshToken = (string) $request->input('refresh_token', '');
        $row = DB::table('mcp_agent_tokens')
            ->where('oauth_client_id', $client->id)
            ->where('refresh_token_hash', hash('sha256', $refreshToken))
            ->whereNull('revoked_at')
            ->first();
        if (! $row || ! $row->refresh_expires_at || now()->greaterThanOrEqualTo($row->refresh_expires_at)) {
            return $this->oauthError('invalid_grant', 'The refresh token is invalid or expired.', 400);
        }

        $plainToken = 'opmca_'.Str::random(64);
        DB::table('mcp_agent_tokens')->where('id', $row->id)->update([
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addHour(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'access_token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'refresh_token' => $refreshToken,
            'scope' => implode(' ', json_decode((string) $row->scopes, true) ?: []),
        ], 200, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }

    private function issueAuthorizationTokens(object $client, array $scopes): JsonResponse
    {
        $plainToken = 'opmca_'.Str::random(64);
        $refreshToken = 'opmcr_'.Str::random(64);
        $now = now();
        DB::table('mcp_agent_tokens')->insert([
            'oauth_client_id' => $client->id,
            'name' => 'OAuth: '.mb_substr((string) $client->name, 0, 100),
            'token_hash' => hash('sha256', $plainToken),
            'scopes' => json_encode($scopes, JSON_THROW_ON_ERROR),
            'refresh_token_hash' => hash('sha256', $refreshToken),
            'refresh_expires_at' => $now->copy()->addDays(90),
            'last_used_at' => null,
            'expires_at' => $now->copy()->addHour(),
            'revoked_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return response()->json([
            'access_token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'refresh_token' => $refreshToken,
            'scope' => implode(' ', $scopes),
        ], 200, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }

    public function authorizationServerMetadata(): JsonResponse
    {
        return response()->json([
            'issuer' => 'https://onlinepuja.live',
            'authorization_endpoint' => 'https://onlinepuja.live/oauth/authorize',
            'token_endpoint' => 'https://onlinepuja.live/api/oauth/token',
            'grant_types_supported' => ['authorization_code', 'refresh_token', 'client_credentials'],
            'response_types_supported' => ['code'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic'],
            'scopes_supported' => ['growth.read', 'growth.preview', 'code.read', 'code.propose', 'integrations.read'],
        ]);
    }

    public function protectedResourceMetadata(Request $request): JsonResponse
    {
        $isDeveloper = $request->is('api/mcp/dev')
            || $request->is('.well-known/oauth-protected-resource/api/mcp/dev');
        return response()->json([
            'resource' => $isDeveloper ? 'https://onlinepuja.live/api/mcp/dev' : 'https://onlinepuja.live/api/mcp',
            'authorization_servers' => ['https://onlinepuja.live'],
            'scopes_supported' => $isDeveloper
                ? ['code.read', 'code.propose', 'integrations.read']
                : ['growth.read', 'growth.preview'],
            'bearer_methods_supported' => ['header'],
        ]);
    }

    public function developerProtectedResourceMetadata(): JsonResponse
    {
        return response()->json([
            'resource' => 'https://onlinepuja.live/api/mcp/dev',
            'authorization_servers' => ['https://onlinepuja.live'],
            'scopes_supported' => ['code.read', 'code.propose', 'integrations.read'],
            'bearer_methods_supported' => ['header'],
        ]);
    }

    private function scopeDependenciesValid(array $scopes): bool
    {
        return (! in_array('growth.preview', $scopes, true) || in_array('growth.read', $scopes, true))
            && (! in_array('code.propose', $scopes, true) || in_array('code.read', $scopes, true));
    }

    private function isGoogleRedirectUri(string $uri): bool
    {
        $parts = parse_url($uri);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || ! in_array(strtolower((string) ($parts['host'] ?? '')), [
                'oauth-redirect.googleusercontent.com',
                'oauth-redirect-sandbox.googleusercontent.com',
                'oauth-redirect-test.googleusercontent.com',
            ], true)
            || isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }

        return (bool) preg_match('#^/[ra]/[A-Za-z0-9._-]{1,200}$#', (string) ($parts['path'] ?? ''));
    }

    private function credentials(Request $request): array
    {
        $clientId = $request->input('client_id');
        $clientSecret = $request->input('client_secret');

        if ((! is_string($clientId) || ! is_string($clientSecret)) && $request->getUser() !== null) {
            $clientId = $request->getUser();
            $clientSecret = $request->getPassword();
        }

        return [
            is_string($clientId) ? $clientId : '',
            is_string($clientSecret) ? $clientSecret : '',
        ];
    }

    private function oauthError(string $error, string $description, int $status): JsonResponse
    {
        return response()->json([
            'error' => $error,
            'error_description' => $description,
        ], $status, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }
}
