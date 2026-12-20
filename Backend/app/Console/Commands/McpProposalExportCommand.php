<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class McpProposalExportCommand extends Command
{
    protected $signature = 'mcp:proposal-export {id : Approved proposal ID}';
    protected $description = 'Export an approved proposal to storage for manual review and application';

    public function handle(): int
    {
        $proposal = DB::table('mcp_code_proposals')->where('id', (int) $this->argument('id'))->first();
        if (! $proposal) {
            $this->error('Proposal not found.');
            return self::FAILURE;
        }
        if ($proposal->status !== 'approved') {
            $this->error('Only approved proposals can be exported.');
            return self::FAILURE;
        }

        $patch = '';
        foreach (json_decode((string) $proposal->changes, true) ?: [] as $change) {
            $path = str_replace('\\', '/', $change['path']);
            $diff = trim($change['diff']);
            $diff = preg_replace('/\A(?:diff --git [^\r\n]*\r?\n)?--- [^\r\n]*\r?\n\+\+\+ [^\r\n]*\r?\n/', '', $diff, 1) ?? $diff;
            $patch .= "diff --git a/{$path} b/{$path}\n--- a/{$path}\n+++ b/{$path}\n{$diff}\n\n";
        }
        $relativePath = 'mcp-proposals/proposal-'.$proposal->id.'.patch';
        Storage::disk('local')->put($relativePath, $patch);
        $absolutePath = Storage::disk('local')->path($relativePath);
        @chmod($absolutePath, 0600);
        $this->info('Patch exported for manual review: '.$absolutePath);
        $this->line('Export does not modify application source or deploy code.');
        return self::SUCCESS;
    }
}
