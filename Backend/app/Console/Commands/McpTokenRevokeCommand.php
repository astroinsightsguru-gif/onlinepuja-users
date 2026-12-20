<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class McpTokenRevokeCommand extends Command
{
    protected $signature = 'mcp:token-revoke {id : MCP token ID}';

    protected $description = 'Revoke an MCP bearer token';

    public function handle(): int
    {
        $updated = DB::table('mcp_agent_tokens')
            ->where('id', $this->argument('id'))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'updated_at' => now()]);

        if (! $updated) {
            $this->error('No active MCP token found with that ID.');
            return self::FAILURE;
        }

        $this->info('MCP token revoked.');
        return self::SUCCESS;
    }
}
