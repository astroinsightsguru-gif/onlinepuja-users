<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class McpAuditLogger
{
    public function record(string $tool, array $arguments, string $status): void
    {
        $request = request();
        $token = $request->attributes->get('mcp_agent_token');
        $clientName = $request->attributes->get('mcp_client_name');
        $safeArguments = $this->redact($arguments);

        DB::table('mcp_tool_audits')->insert([
            'token_id' => $token->id ?? null,
            'client_name' => $clientName ? mb_substr((string) $clientName, 0, 120) : null,
            'tool_name' => mb_substr($tool, 0, 120),
            'status' => mb_substr($status, 0, 24),
            'arguments' => json_encode($safeArguments, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            'created_at' => now(),
        ]);
    }

    private function redact(array $value): array
    {
        $safe = [];
        foreach ($value as $key => $item) {
            $name = strtolower((string) $key);
            if (preg_match('/token|secret|password|authorization|api.?key/', $name)) {
                $safe[$key] = '[redacted]';
            } elseif (is_array($item)) {
                $safe[$key] = $this->redact($item);
            } elseif (is_string($item)) {
                $safe[$key] = mb_substr($item, 0, 1000);
            } elseif (is_scalar($item) || $item === null) {
                $safe[$key] = $item;
            } else {
                $safe[$key] = '[unsupported value]';
            }
        }

        return $safe;
    }
}
