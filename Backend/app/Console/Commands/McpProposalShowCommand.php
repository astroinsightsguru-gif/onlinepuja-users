<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class McpProposalShowCommand extends Command
{
    protected $signature = 'mcp:proposal-show {id : Proposal ID}';
    protected $description = 'Show a submitted MCP code proposal and its diffs';

    public function handle(): int
    {
        $proposal = DB::table('mcp_code_proposals')->where('id', (int) $this->argument('id'))->first();
        if (! $proposal) {
            $this->error('Proposal not found.');
            return self::FAILURE;
        }

        $this->line('#'.$proposal->id.' '.$proposal->title.' ['.$proposal->status.']');
        $this->line('Client: '.($proposal->client_name ?: 'unknown').' | Submitted: '.$proposal->created_at);
        $this->newLine();
        $this->line($proposal->summary);
        foreach (json_decode((string) $proposal->changes, true) ?: [] as $change) {
            $this->newLine();
            $this->line('--- '.$change['path'].' ---');
            $this->line($change['diff']);
        }
        return self::SUCCESS;
    }
}
