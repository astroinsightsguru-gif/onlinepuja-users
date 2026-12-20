<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class McpTokenCreateCommand extends Command
{
    protected $signature = 'mcp:token-create {name : A label for the agent} {--scopes=growth.read : Comma-separated scopes} {--expires= : Expiry in days; omit for no expiry}';

    protected $description = 'Create a scoped bearer token for a private MCP client';

    public function handle(): int
    {
        $allowedScopes = ['growth.read', 'growth.preview', 'code.read', 'code.propose', 'integrations.read'];
        $scopes = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $this->option('scopes'))))));
        if (! $scopes || array_diff($scopes, $allowedScopes)) {
            throw new InvalidArgumentException('Scopes must be selected from: '.implode(', ', $allowedScopes));
        }
        if (in_array('growth.preview', $scopes, true) && ! in_array('growth.read', $scopes, true)) {
            throw new InvalidArgumentException('growth.preview tokens must also include growth.read.');
        }
        if (in_array('code.propose', $scopes, true) && ! in_array('code.read', $scopes, true)) {
            throw new InvalidArgumentException('code.propose tokens must also include code.read.');
        }
        if (! array_intersect($scopes, ['growth.read', 'code.read', 'integrations.read'])) {
            throw new InvalidArgumentException('Choose at least one read scope: growth.read, code.read, or integrations.read.');
        }

        $expiryDays = $this->option('expires');
        if ($expiryDays !== null && (! ctype_digit((string) $expiryDays) || (int) $expiryDays < 1)) {
            throw new InvalidArgumentException('--expires must be a positive number of days.');
        }

        $plainToken = 'opmcp_'.Str::random(64);
        $id = DB::table('mcp_agent_tokens')->insertGetId([
            'name' => mb_substr((string) $this->argument('name'), 0, 120),
            'token_hash' => hash('sha256', $plainToken),
            'scopes' => json_encode($scopes, JSON_THROW_ON_ERROR),
            'expires_at' => $expiryDays ? now()->addDays((int) $expiryDays) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->info('MCP token created. Copy it now; it will not be shown again.');
        $this->line('Token ID: '.$id);
        $this->line('Endpoint: '.rtrim((string) config('app.url'), '/').'/api/mcp');
        $this->line('Scopes: '.implode(', ', $scopes));
        $this->line('Bearer token: '.$plainToken);
        $this->warn('Store the token in your agent secret manager. Revoke with: php artisan mcp:token-revoke '.$id);

        return self::SUCCESS;
    }
}
