<?php

namespace App\Mcp;

use App\Services\FestivalCampaignEngine;
use App\Services\McpAuditLogger;
use Illuminate\Support\Facades\DB;
use App\Mcp\ToolCallException;
use Throwable;

class GrowthTools
{
    public function growthOverview(): array
    {
        return $this->audited('growth_overview', [], function () {
            return [
                'as_of' => now()->toIso8601String(),
                'keywords' => DB::table('keywords')->count(),
                'content' => [
                    'drafted' => DB::table('content_plans')->where('status', 'drafted')->count(),
                    'approved' => DB::table('content_plans')->where('status', 'approved')->count(),
                    'published' => DB::table('content_plans')->where('status', 'published')->count(),
                ],
                'seo' => [
                    'open_issues' => DB::table('seo_issues')->where('status', 'open')->count(),
                    'fixed_issues' => DB::table('seo_issues')->where('status', 'fixed')->count(),
                ],
                'ai_models' => DB::table('ai_models')->count(),
                'scheduled_festivals' => DB::table('hindu_festivals')->where('scheduled', true)->count(),
            ];
        });
    }

    public function listOpenSeoIssues(int $limit = 10): array
    {
        return $this->audited('list_open_seo_issues', ['limit' => $limit], function () use ($limit) {
            $limit = max(1, min(50, $limit));
            $issues = DB::table('seo_issues')
                ->where('status', 'open')
                ->select('id', 'type', 'severity', 'page_url', 'detail', 'updated_at')
                ->orderByDesc('updated_at')
                ->limit($limit)
                ->get()
                ->map(function ($issue) {
                    $issue->detail = json_decode((string) $issue->detail, true) ?: null;
                    return $issue;
                });

            return ['count' => $issues->count(), 'items' => $issues->all()];
        });
    }

    public function listContentPlans(string $status = 'drafted', int $limit = 10): array
    {
        return $this->audited('list_content_plans', ['status' => $status, 'limit' => $limit], function () use ($status, $limit) {
            $allowedStatuses = ['idea', 'drafted', 'critic_failed', 'approved', 'published'];
            if (! in_array($status, $allowedStatuses, true)) {
                throw new ToolCallException('Status must be one of: '.implode(', ', $allowedStatuses).'.');
            }

            $limit = max(1, min(50, $limit));
            $plans = DB::table('content_plans')
                ->where(function ($query) {
                    $query->where('channel', 'web')->orWhereNull('channel');
                })
                ->whereNotIn('pillar', ['supply', 'festival'])
                ->where('status', $status)
                ->select('id', 'title', 'pillar', 'status', 'channel', 'updated_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            return ['status' => $status, 'count' => $plans->count(), 'items' => $plans->all()];
        });
    }

    public function previewFestivalCampaign(string $festival): array
    {
        return $this->audited('preview_festival_campaign', ['festival' => $festival], function () use ($festival) {
            $festival = trim($festival);
            if ($festival === '' || mb_strlen($festival) > 120) {
                throw new ToolCallException('Provide a festival name between 1 and 120 characters.');
            }

            // This builds a preview package only; it does not schedule or send it.
            return app(FestivalCampaignEngine::class)->buildCampaignContent($festival);
        });
    }

    private function audited(string $tool, array $arguments, callable $callback): array
    {
        try {
            $result = $callback();
            app(McpAuditLogger::class)->record($tool, $arguments, 'ok');
            return $result;
        } catch (Throwable $e) {
            app(McpAuditLogger::class)->record($tool, $arguments, 'error');
            if ($e instanceof ToolCallException) {
                throw $e;
            }

            report($e);
            throw new ToolCallException('The requested OnlinePuja Growth Hub operation failed.');
        }
    }
}
