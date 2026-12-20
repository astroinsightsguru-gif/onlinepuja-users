<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class McpProposalReviewCommand extends Command
{
    protected $signature = 'mcp:proposal-review {id : Proposal ID} {decision : approved or rejected} {--reviewer= : Reviewer name}';
    protected $description = 'Approve or reject an MCP code proposal without applying it';

    public function handle(): int
    {
        $decision = (string) $this->argument('decision');
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            $this->error('Decision must be approved or rejected.');
            return self::INVALID;
        }
        $proposal = DB::table('mcp_code_proposals')->where('id', (int) $this->argument('id'))->first();
        if (! $proposal) {
            $this->error('Proposal not found.');
            return self::FAILURE;
        }
        if ($proposal->status !== 'pending') {
            $this->error('Only pending proposals can be reviewed.');
            return self::FAILURE;
        }

        DB::table('mcp_code_proposals')->where('id', $proposal->id)->update([
            'status' => $decision,
            'reviewer' => mb_substr((string) ($this->option('reviewer') ?: get_current_user()), 0, 120),
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        $this->info('Proposal '.$decision.'. No application files were changed.');
        return self::SUCCESS;
    }
}
