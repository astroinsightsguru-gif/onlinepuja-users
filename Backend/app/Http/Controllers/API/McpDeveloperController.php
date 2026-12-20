<?php

namespace App\Http\Controllers\API;

use App\Mcp\DeveloperTools;
use App\Mcp\ToolCallException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Separate coding and integration-inspection MCP surface. */
class McpDeveloperController
{
    public function handle(Request $request, DeveloperTools $tools): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return response('', 204, ['Allow' => 'POST, OPTIONS']);
        }
        if (! $request->isMethod('POST')) {
            return response()->json(['error' => 'MCP uses POST over Streamable HTTP.'], 405, ['Allow' => 'POST, OPTIONS']);
        }

        $message = json_decode($request->getContent(), true);
        if (! is_array($message) || array_is_list($message) || ($message['jsonrpc'] ?? null) !== '2.0') {
            return $this->rpcError(null, -32600, 'Invalid JSON-RPC request.');
        }
        $id = $message['id'] ?? null;
        $method = $message['method'] ?? null;
        if (! is_string($method)) {
            return $this->rpcError($id, -32600, 'A JSON-RPC method is required.');
        }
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
            return $this->rpcError($id, -32603, 'The developer MCP request could not be completed.');
        }
    }

    private function initialize(array $params): array
    {
        $version = $params['protocolVersion'] ?? null;
        $supported = ['2024-11-05', '2025-03-26', '2025-06-18', '2025-11-25'];
        return [
            'protocolVersion' => is_string($version) && in_array($version, $supported, true) ? $version : '2025-11-25',
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => ['name' => 'OnlinePuja Developer MCP', 'version' => '1.0.0'],
            'instructions' => 'Use source tools to inspect the backend. Code changes are submitted as review proposals only; this server never writes application files, runs shell commands, deploys, or reveals secret values.',
        ];
    }

    private function toolDefinitions(): array
    {
        $readOnly = ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
        return [
            [
                'name' => 'list_backend_files',
                'title' => 'List Backend Source Files',
                'description' => 'Lists files and folders in approved Laravel source roots. Excludes credentials, vendor, storage, cache, uploads, and git internals.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'directory' => ['type' => 'string', 'default' => 'app'],
                    'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 100],
                ], 'additionalProperties' => false],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'search_backend_code',
                'title' => 'Search Backend Code',
                'description' => 'Searches approved source files for literal text and returns bounded file/line matches. Never searches .env, vendor, storage, cache, uploads, or git internals.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'query' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 160],
                    'directory' => ['type' => 'string', 'default' => 'app'],
                    'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 30],
                ], 'required' => ['query'], 'additionalProperties' => false],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'read_backend_file',
                'title' => 'Read Backend Source File',
                'description' => 'Reads a bounded line range from an approved source file. Credentials and private keys are redacted; secret files are inaccessible.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'path' => ['type' => 'string'],
                    'start_line' => ['type' => 'integer', 'minimum' => 1, 'default' => 1],
                    'max_lines' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 400, 'default' => 200],
                ], 'required' => ['path'], 'additionalProperties' => false],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'integration_catalog',
                'title' => 'Integration Catalog',
                'description' => 'Lists configured AI, social, and platform integrations with status flags only. It does not return credentials or contact external services.',
                'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
                'annotations' => $readOnly,
            ],
            [
                'name' => 'propose_code_change',
                'title' => 'Propose Backend Code Change',
                'description' => 'Stores a unified diff for human review. Proposals do not edit source files, run commands, or deploy. Only approved Laravel source roots are accepted.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 160],
                    'summary' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 3000],
                    'changes' => ['type' => 'array', 'minItems' => 1, 'maxItems' => 5, 'items' => ['type' => 'object', 'properties' => [
                        'path' => ['type' => 'string'],
                        'diff' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 40000],
                    ], 'required' => ['path', 'diff'], 'additionalProperties' => false]],
                ], 'required' => ['title', 'summary', 'changes'], 'additionalProperties' => false],
                'annotations' => ['readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false],
            ],
            [
                'name' => 'get_code_proposal',
                'title' => 'Get Your Code Proposal',
                'description' => 'Reads the status and diff of a proposal created by this OAuth client.',
                'inputSchema' => ['type' => 'object', 'properties' => ['proposal_id' => ['type' => 'integer', 'minimum' => 1]], 'required' => ['proposal_id'], 'additionalProperties' => false],
                'annotations' => $readOnly,
            ],
        ];
    }

    private function callTool(DeveloperTools $tools, array $params): array
    {
        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? [];
        if (! is_string($name) || ! is_array($arguments)) {
            return $this->toolError('Tool name and object arguments are required.');
        }

        try {
            $result = match ($name) {
                'list_backend_files' => $tools->listBackendFiles($this->stringArg($arguments, 'directory', 'app'), $this->integerArg($arguments, 'limit', 100)),
                'search_backend_code' => $tools->searchBackendCode($this->requiredString($arguments, 'query'), $this->stringArg($arguments, 'directory', 'app'), $this->integerArg($arguments, 'limit', 30)),
                'read_backend_file' => $tools->readBackendFile($this->requiredString($arguments, 'path'), $this->integerArg($arguments, 'start_line', 1), $this->integerArg($arguments, 'max_lines', 200)),
                'integration_catalog' => $this->noArguments($arguments, fn () => $tools->integrationCatalog()),
                'propose_code_change' => $tools->proposeCodeChange($this->requiredString($arguments, 'title'), $this->requiredString($arguments, 'summary'), $this->requiredArray($arguments, 'changes')),
                'get_code_proposal' => $tools->getCodeProposal($this->requiredInteger($arguments, 'proposal_id')),
                default => throw new ToolCallException('Unknown developer tool: '.$name),
            };
        } catch (ToolCallException $exception) {
            return $this->toolError($exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            return $this->toolError('The requested developer MCP operation failed.');
        }

        return ['content' => [[
            'type' => 'text',
            'text' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
        ]]];
    }

    private function requiredString(array $arguments, string $key): string
    {
        $value = $arguments[$key] ?? null;
        if (! is_string($value) || trim($value) === '') {
            throw new ToolCallException('The '.$key.' argument is required.');
        }
        return $value;
    }

    private function stringArg(array $arguments, string $key, string $default): string
    {
        $value = $arguments[$key] ?? $default;
        if (! is_string($value)) {
            throw new ToolCallException($key.' must be a string.');
        }
        return $value;
    }

    private function integerArg(array $arguments, string $key, int $default): int
    {
        $value = $arguments[$key] ?? $default;
        if (! is_int($value)) {
            throw new ToolCallException($key.' must be an integer.');
        }
        return $value;
    }

    private function requiredInteger(array $arguments, string $key): int
    {
        $value = $arguments[$key] ?? null;
        if (! is_int($value) || $value < 1) {
            throw new ToolCallException($key.' must be a positive integer.');
        }
        return $value;
    }

    private function requiredArray(array $arguments, string $key): array
    {
        $value = $arguments[$key] ?? null;
        if (! is_array($value) || ! array_is_list($value)) {
            throw new ToolCallException($key.' must be a JSON array.');
        }
        return $value;
    }

    private function noArguments(array $arguments, callable $callback): array
    {
        if ($arguments) {
            throw new ToolCallException('This tool does not accept arguments.');
        }
        return $callback();
    }

    private function toolError(string $message): array
    {
        return ['isError' => true, 'content' => [['type' => 'text', 'text' => $message]]];
    }

    private function rpcError(mixed $id, int $code, string $message): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]], 200);
    }
}
