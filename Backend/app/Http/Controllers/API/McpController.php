<?php

namespace App\Http\Controllers\API;

use App\Mcp\GrowthTools;
use App\Mcp\ToolCallException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Streamable HTTP MCP endpoint for the OnlinePuja Growth Hub.
 *
 * Kept on Laravel's existing HTTP stack so it can run with the production
 * dependency lockfile, which pins a Google client incompatible with the MCP
 * SDK's PSR message requirement.
 */
class McpController
{
    private const PROTOCOL_VERSION = '2025-11-25';

    public function handle(Request $request, GrowthTools $tools): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return response('', 204, ['Allow' => 'POST, OPTIONS']);
        }

        if (! $request->isMethod('POST')) {
            return response()->json(['error' => 'MCP uses POST over Streamable HTTP.'], 405, [
                'Allow' => 'POST, OPTIONS',
            ]);
        }

        $message = json_decode($request->getContent(), true);
        if (! is_array($message) || array_is_list($message) || ! isset($message['jsonrpc']) || $message['jsonrpc'] !== '2.0') {
            return $this->rpcError(null, -32600, 'Invalid JSON-RPC request.');
        }

        $id = $message['id'] ?? null;
        $method = $message['method'] ?? null;
        if (! is_string($method)) {
            return $this->rpcError($id, -32600, 'A JSON-RPC method is required.');
        }

        // MCP notifications have no id and must not receive a JSON-RPC body.
        if (! array_key_exists('id', $message)) {
            return response('', 202);
        }

        $params = is_array($message['params'] ?? null) ? $message['params'] : [];
        try {
            $result = match ($method) {
                'initialize' => $this->initialize($params),
                'ping' => (object) [],
                'tools/list' => ['tools' => $this->toolDefinitions()],
                'tools/call' => $this->callTool($tools, $params),
                default => null,
            };

            if ($result === null) {
                return $this->rpcError($id, -32601, 'Method not found.');
            }

            return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
        } catch (Throwable $exception) {
            report($exception);
            return $this->rpcError($id, -32603, 'The MCP request could not be completed.');
        }
    }

    private function initialize(array $params): array
    {
        $clientVersion = $params['protocolVersion'] ?? null;
        $supportedVersions = ['2024-11-05', '2025-03-26', '2025-06-18', '2025-11-25'];
        $version = is_string($clientVersion) && in_array($clientVersion, $supportedVersions, true)
            ? $clientVersion
            : self::PROTOCOL_VERSION;

        return [
            'protocolVersion' => $version,
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => ['name' => 'OnlinePuja Growth Hub', 'version' => '1.0.0'],
            'instructions' => 'Use read tools for current Growth Hub status. Campaign previews do not schedule or send messages. No publishing or customer records are exposed by this server.',
        ];
    }

    private function toolDefinitions(): array
    {
        $readOnly = ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];

        return [
            [
                'name' => 'growth_overview',
                'title' => 'Growth Hub Overview',
                'description' => 'Returns aggregate Growth Hub counts for keywords, content, SEO issues, AI models, and scheduled festivals.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'list_open_seo_issues',
                'title' => 'List Open SEO Issues',
                'description' => 'Lists open SEO audit issues with their URL, severity, and short audit details. Limit is 1 to 50.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 10]],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'list_content_plans',
                'title' => 'List Content Plans',
                'description' => 'Lists web content plans in one allowed status: idea, drafted, critic_failed, approved, or published. Limit is 1 to 50.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['idea', 'drafted', 'critic_failed', 'approved', 'published'], 'default' => 'drafted'],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 10],
                    ],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'preview_festival_campaign',
                'title' => 'Preview Festival Campaign',
                'description' => 'Builds a campaign content preview for a festival. It does not schedule, publish, or send the campaign.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['festival' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 120]],
                    'required' => ['festival'],
                    'additionalProperties' => false,
                ],
                'annotations' => $readOnly,
            ],
        ];
    }

    private function callTool(GrowthTools $tools, array $params): array
    {
        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? [];
        if (! is_string($name) || ! is_array($arguments)) {
            return $this->toolError('Tool name and object arguments are required.');
        }

        try {
            $result = match ($name) {
                'growth_overview' => $this->noArguments($arguments, fn () => $tools->growthOverview()),
                'list_open_seo_issues' => $this->listSeoIssues($tools, $arguments),
                'list_content_plans' => $this->listContentPlans($tools, $arguments),
                'preview_festival_campaign' => $this->previewFestival($tools, $arguments),
                default => throw new ToolCallException('Unknown tool: '.$name),
            };
        } catch (ToolCallException $exception) {
            return $this->toolError($exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            return $this->toolError('The requested Growth Hub operation failed.');
        }

        return [
            'content' => [[
                'type' => 'text',
                'text' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            ]],
        ];
    }

    private function noArguments(array $arguments, callable $callback): array
    {
        if ($arguments) {
            throw new ToolCallException('This tool does not accept arguments.');
        }
        return $callback();
    }

    private function listSeoIssues(GrowthTools $tools, array $arguments): array
    {
        $this->validateKeys($arguments, ['limit']);
        $limit = $arguments['limit'] ?? 10;
        if (! is_int($limit) || $limit < 1 || $limit > 50) {
            throw new ToolCallException('Limit must be an integer from 1 to 50.');
        }
        return $tools->listOpenSeoIssues($limit);
    }

    private function listContentPlans(GrowthTools $tools, array $arguments): array
    {
        $this->validateKeys($arguments, ['status', 'limit']);
        $status = $arguments['status'] ?? 'drafted';
        $limit = $arguments['limit'] ?? 10;
        if (! is_string($status) || ! is_int($limit) || $limit < 1 || $limit > 50) {
            throw new ToolCallException('Provide an allowed status and an integer limit from 1 to 50.');
        }
        return $tools->listContentPlans($status, $limit);
    }

    private function previewFestival(GrowthTools $tools, array $arguments): array
    {
        $this->validateKeys($arguments, ['festival']);
        if (! is_string($arguments['festival'] ?? null)) {
            throw new ToolCallException('A festival name is required.');
        }
        return $tools->previewFestivalCampaign($arguments['festival']);
    }

    private function validateKeys(array $arguments, array $allowed): void
    {
        if (array_diff(array_keys($arguments), $allowed)) {
            throw new ToolCallException('The tool received an unsupported argument.');
        }
    }

    private function toolError(string $message): array
    {
        return ['isError' => true, 'content' => [['type' => 'text', 'text' => $message]]];
    }

    private function rpcError(mixed $id, int $code, string $message): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => ['code' => $code, 'message' => $message],
        ], 200);
    }
}
