<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class McpProposalListCommand extends Command
{
    protected $signature = 'mcp:proposal-list {--status=pending : Filter by pending, approved, rejected, or all}';
    protected $description = 'List code change proposals submitted through the developer MCP';

    public function handle(): int
    {
        $status = (string) $this->option('status');
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $this->error('Status must be pending, approved, rejected, or all.');
            return self::INVALID;
        }

        $query = DB::table('mcp_code_proposals')->orderByDesc('id')->limit(100);
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $rows = $query->get(['id', 'title', 'status', 'client_name', 'created_at']);
        if ($rows->isEmpty()) {
            $this->info('No proposals found.');
            return self::SUCCESS;
        }

        $this->table(['ID', 'Title', 'Status', 'Client', 'Created'], $rows->map(fn ($row) => [(int) $row->id, $row->title, $row->status, $row->client_name ?: '-', $row->created_at])->all());
        return self::SUCCESS;
    }
}
