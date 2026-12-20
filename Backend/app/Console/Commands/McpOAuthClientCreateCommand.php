<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class McpOAuthClientCreateCommand extends Command
{
    protected $signature = 'mcp:oauth-client-create {name : A label for the Gemini or agent client} {--scopes=growth.read : Space- or comma-separated scopes} {--redirect-uri= : Exact HTTPS OAuth callback URI for authorization-code clients}';

    protected $description = 'Create pre-registered OAuth client credentials for MCP';

    public function handle(): int
    {
        $rawScopes = preg_split('/[\s,]+/', trim((string) $this->option('scopes'))) ?: [];
        $scopes = array_values(array_unique(array_filter($rawScopes)));
        $allowedScopes = ['growth.read', 'growth.preview', 'code.read', 'code.propose', 'integrations.read'];

        $hasReadScope = in_array('growth.read', $scopes, true)
            || in_array('code.read', $scopes, true)
            || in_array('integrations.read', $scopes, true);
        $dependenciesValid = (! in_array('growth.preview', $scopes, true) || in_array('growth.read', $scopes, true))
            && (! in_array('code.propose', $scopes, true) || in_array('code.read', $scopes, true));
        if (! $scopes || ! $hasReadScope || array_diff($scopes, $allowedScopes) || ! $dependenciesValid) {
            throw new InvalidArgumentException('Choose valid scopes. growth.preview requires growth.read; code.propose requires code.read.');
        }

        $redirectUri = trim((string) $this->option('redirect-uri'));
        if ($redirectUri !== '' && (! filter_var($redirectUri, FILTER_VALIDATE_URL) || parse_url($redirectUri, PHP_URL_SCHEME) !== 'https')) {
            throw new InvalidArgumentException('--redirect-uri must be an exact HTTPS URL.');
        }

        $clientId = 'opmcp_'.Str::lower(Str::random(40));
        $clientSecret = 'opsec_'.Str::random(64);
        $id = DB::table('mcp_oauth_clients')->insertGetId([
            'name' => mb_substr((string) $this->argument('name'), 0, 120),
            'client_id' => $clientId,
            'client_secret_hash' => hash('sha256', $clientSecret),
            'scopes' => json_encode($scopes, JSON_THROW_ON_ERROR),
            'redirect_uri' => $redirectUri ?: null,
            'revoked_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->info('OAuth client created. Copy the secret now; it cannot be retrieved later.');
        $this->line('Client record ID: '.$id);
        $this->line('Client ID: '.$clientId);
        $this->line('Client secret: '.$clientSecret);
        $this->line('Scopes: '.implode(' ', $scopes));

        return self::SUCCESS;
    }
}
