<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class McpOAuthClientRevokeCommand extends Command
{
    protected $signature = 'mcp:oauth-client-revoke {id : OAuth client record ID}';

    protected $description = 'Revoke an OAuth client and prevent it from minting new MCP tokens';

    public function handle(): int
    {
        $updated = DB::table('mcp_oauth_clients')
            ->where('id', $this->argument('id'))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'updated_at' => now()]);

        if (! $updated) {
            $this->error('No active MCP OAuth client found with that ID.');
            return self::FAILURE;
        }

        DB::table('mcp_agent_tokens')
            ->where('oauth_client_id', $this->argument('id'))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'updated_at' => now()]);

        $this->info('OAuth client revoked and its outstanding MCP access tokens invalidated.');
        return self::SUCCESS;
    }
}
