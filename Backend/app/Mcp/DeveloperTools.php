<?php

namespace App\Mcp;

use App\AI\ProviderManager;
use App\Services\McpAuditLogger;
use App\Social\PublisherManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;

/** Read-only source and integration inspection plus review-gated code proposals. */
class DeveloperTools
{
    private const SOURCE_ROOTS = ['app', 'routes', 'config', 'database', 'resources', 'bootstrap', 'tests'];
    private const ROOT_FILES = ['artisan', 'composer.json'];
    private const SOURCE_EXTENSIONS = ['php', 'js', 'mjs', 'ts', 'tsx', 'vue', 'json', 'md', 'yml', 'yaml', 'xml', 'css', 'scss', 'html'];
    private const EXCLUDED_DIRS = ['.git', 'vendor', 'storage', 'node_modules', 'cache', 'logs'];

    public function listBackendFiles(string $directory = 'app', int $limit = 100): array
    {
        $args = ['directory' => $directory, 'limit' => $limit];
        return $this->audited('list_backend_files', $args, function () use ($directory, $limit) {
            $limit = max(1, min(200, $limit));
            $base = $this->resolveDirectory($directory);
            $items = [];

            foreach (scandir($base) ?: [] as $name) {
                if ($name === '.' || $name === '..' || str_starts_with($name, '.')) {
                    continue;
                }
                $absolute = $base.DIRECTORY_SEPARATOR.$name;
                $relative = $this->relativePath($absolute);
                if (is_link($absolute) || $this->isExcludedPath($relative)) {
                    continue;
                }

                if (is_dir($absolute) && $this->isAllowedDirectory($relative)) {
                    $items[] = ['path' => $relative, 'type' => 'directory'];
                } elseif (is_file($absolute) && $this->isAllowedSourceFile($relative)) {
                    $items[] = ['path' => $relative, 'type' => 'file', 'bytes' => filesize($absolute)];
                }
                if (count($items) >= $limit) {
                    break;
                }
            }

            return ['directory' => $directory, 'count' => count($items), 'items' => $items];
        });
    }

    public function readBackendFile(string $path, int $startLine = 1, int $maxLines = 200): array
    {
        $args = ['path' => $path, 'start_line' => $startLine, 'max_lines' => $maxLines];
        return $this->audited('read_backend_file', $args, function () use ($path, $startLine, $maxLines) {
            $absolute = $this->resolveFile($path);
            $size = filesize($absolute);
            if ($size === false || $size > 512 * 1024) {
                throw new ToolCallException('The requested source file is larger than the 512 KB read limit.');
            }

            $lines = file($absolute, FILE_IGNORE_NEW_LINES);
            if ($lines === false) {
                throw new ToolCallException('The requested source file could not be read.');
            }

            $startLine = max(1, $startLine);
            $maxLines = max(1, min(400, $maxLines));
            $slice = array_slice($lines, $startLine - 1, $maxLines, true);
            $numbered = [];
            foreach ($slice as $lineNumber => $line) {
                $numbered[] = ['line' => $lineNumber + 1, 'text' => $this->redact($line)];
            }

            return [
                'path' => $path,
                'start_line' => $startLine,
                'total_lines' => count($lines),
                'returned_lines' => count($numbered),
                'lines' => $numbered,
            ];
        });
    }

    public function searchBackendCode(string $query, string $directory = 'app', int $limit = 30): array
    {
        $args = ['query' => $query, 'directory' => $directory, 'limit' => $limit];
        return $this->audited('search_backend_code', $args, function () use ($query, $directory, $limit) {
            $query = trim($query);
            if ($query === '' || mb_strlen($query) > 160) {
                throw new ToolCallException('Search text must be between 1 and 160 characters.');
            }

            $base = $this->resolveDirectory($directory);
            $limit = max(1, min(100, $limit));
            $matches = [];
            $scannedBytes = 0;
            $scannedFiles = 0;

            foreach ($this->sourceFiles($base) as $file) {
                $size = $file->getSize();
                if ($size > 512 * 1024) {
                    continue;
                }
                $scannedBytes += $size;
                if ($scannedBytes > 12 * 1024 * 1024 || ++$scannedFiles > 2500) {
                    break;
                }

                $handle = new \SplFileObject($file->getPathname(), 'r');
                foreach ($handle as $lineNumber => $line) {
                    if (is_string($line) && stripos($line, $query) !== false) {
                        $matches[] = [
                            'path' => $this->relativePath($file->getPathname()),
                            'line' => $lineNumber + 1,
                            'text' => mb_substr($this->redact(trim($line)), 0, 500),
                        ];
                        if (count($matches) >= $limit) {
                            break 2;
                        }
                    }
                }
            }

            return [
                'query' => $query,
                'directory' => $directory,
                'count' => count($matches),
                'scan_limited' => $scannedBytes > 12 * 1024 * 1024 || $scannedFiles >= 2500,
                'matches' => $matches,
            ];
        });
    }

    public function integrationCatalog(): array
    {
        return $this->audited('integration_catalog', [], function () {
            $providers = app(ProviderManager::class);
            $ai = [];
            $providerGroups = [];
            foreach (['text' => 'textProviders', 'image' => 'imageProviders', 'video' => 'videoProviders'] as $kind => $method) {
                try {
                    $providerGroups[$kind] = $providers->{$method}();
                } catch (Throwable) {
                    $providerGroups[$kind] = [];
                }
            }
            foreach ($providerGroups as $kind => $engines) {
                foreach ($engines as $slug => $engine) {
                    try {
                        $configured = (bool) $engine->isConfigured();
                    } catch (Throwable) {
                        $configured = false;
                    }
                    $ai[] = ['type' => $kind, 'id' => (string) $slug, 'configured' => $configured];
                }
            }

            $social = [];
            foreach (app(PublisherManager::class)->publishers() as $publisher) {
                $platform = $publisher->platform();
                try {
                    $appConfigured = (bool) $publisher->isAppConfigured();
                } catch (Throwable) {
                    $appConfigured = false;
                }
                $social[] = [
                    'platform' => $platform,
                    'label' => $publisher->label(),
                    'app_configured' => $appConfigured,
                    'connected_business_accounts' => $this->socialAccountCount($platform),
                ];
            }

            $services = [];
            foreach ([
                'firebase' => ['services.firebase.apiKey', 'services.firebase.appId'],
                'mailgun' => ['services.mailgun.domain', 'services.mailgun.secret'],
                'postmark' => ['services.postmark.token'],
                'aws_ses' => ['services.ses.key', 'services.ses.secret'],
                'zego' => ['services.zego.appID', 'services.zego.serverSecret'],
            ] as $id => $keys) {
                $services[] = ['id' => $id, 'configured' => collect($keys)->every(fn ($key) => filled(config($key)))];
            }

            return [
                'ai_providers' => $ai,
                'social_platforms' => $social,
                'platform_services' => $services,
                'safety' => 'Configuration values and credentials are never returned. Status checks do not contact third-party services.',
            ];
        });
    }

    public function proposeCodeChange(string $title, string $summary, array $changes): array
    {
        $args = ['title' => $title, 'summary' => $summary, 'changes' => $changes];
        return $this->audited('propose_code_change', $args, function () use ($title, $summary, $changes) {
            $title = trim($title);
            $summary = trim($summary);
            if ($title === '' || mb_strlen($title) > 160 || $summary === '' || mb_strlen($summary) > 3000) {
                throw new ToolCallException('Provide a title up to 160 characters and a summary up to 3,000 characters.');
            }
            if (! $changes || count($changes) > 5) {
                throw new ToolCallException('A proposal must contain between 1 and 5 file changes.');
            }

            $safeChanges = [];
            $totalBytes = 0;
            foreach ($changes as $change) {
                if (! is_array($change) || ! is_string($change['path'] ?? null) || ! is_string($change['diff'] ?? null)) {
                    throw new ToolCallException('Each change needs a relative source path and a unified diff.');
                }
                $path = $this->validateSourcePath($change['path']);
                $diff = trim($change['diff']);
                if ($diff === '' || mb_strlen($diff) > 40000 || ! str_contains($diff, '@@')) {
                    throw new ToolCallException('Each change needs a unified diff up to 40,000 characters.');
                }
                if ($this->containsCredentialMaterial($diff)) {
                    throw new ToolCallException('The proposal appears to contain a credential or private key and was rejected.');
                }
                $totalBytes += strlen($diff);
                $safeChanges[] = ['path' => $path, 'diff' => $diff];
            }
            if ($totalBytes > 100000) {
                throw new ToolCallException('The combined proposal diff limit is 100 KB.');
            }

            $request = request();
            $token = $request->attributes->get('mcp_agent_token');
            $id = DB::table('mcp_code_proposals')->insertGetId([
                'token_id' => $token->id ?? null,
                'client_name' => $request->attributes->get('mcp_client_name'),
                'title' => $title,
                'summary' => $summary,
                'changes' => json_encode($safeChanges, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
                'status' => 'pending',
                'reviewer' => null,
                'reviewed_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'proposal_id' => $id,
                'status' => 'pending_review',
                'title' => $title,
                'file_count' => count($safeChanges),
                'review_command' => 'php artisan mcp:proposal-show '.$id,
                'apply_policy' => 'This MCP stores proposals only. It does not write to application source or deploy changes.',
            ];
        });
    }

    public function getCodeProposal(int $id): array
    {
        return $this->audited('get_code_proposal', ['proposal_id' => $id], function () use ($id) {
            $token = request()->attributes->get('mcp_agent_token');
            $proposal = DB::table('mcp_code_proposals')
                ->where('id', $id)
                ->where('token_id', $token->id ?? 0)
                ->first();
            if (! $proposal) {
                throw new ToolCallException('No proposal found for this client and ID.');
            }

            return [
                'proposal_id' => (int) $proposal->id,
                'title' => $proposal->title,
                'summary' => $proposal->summary,
                'status' => $proposal->status,
                'changes' => json_decode((string) $proposal->changes, true) ?: [],
                'reviewer' => $proposal->reviewer,
                'reviewed_at' => $proposal->reviewed_at,
            ];
        });
    }

    private function socialAccountCount(string $platform): int
    {
        if (! Schema::hasTable('social_accounts')) {
            return 0;
        }
        return DB::table('social_accounts')->where('platform', $platform)->whereNull('astrologer_id')->count();
    }

    private function sourceFiles(string $base): RecursiveIteratorIterator
    {
        $directory = new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS);
        $filtered = new RecursiveCallbackFilterIterator($directory, function (SplFileInfo $item) use ($base) {
            if ($item->isLink()) {
                return false;
            }
            $relative = $this->relativePath($item->getPathname());
            if ($item->isDir()) {
                return ! $this->isExcludedPath($relative);
            }
            return $this->isAllowedSourceFile($relative);
        });
        return new RecursiveIteratorIterator($filtered, RecursiveIteratorIterator::LEAVES_ONLY);
    }

    private function resolveDirectory(string $directory): string
    {
        $relative = $this->validateSourcePath($directory);
        $absolute = realpath(base_path($relative));
        if (! $absolute || ! is_dir($absolute) || ! $this->isWithinRoot($absolute) || $this->isExcludedPath($relative)) {
            throw new ToolCallException('That backend source directory is not available.');
        }
        return $absolute;
    }

    private function resolveFile(string $path): string
    {
        $relative = $this->validateSourcePath($path);
        $absolute = realpath(base_path($relative));
        if (! $absolute || ! is_file($absolute) || ! $this->isWithinRoot($absolute) || ! $this->isAllowedSourceFile($relative)) {
            throw new ToolCallException('That backend source file is not available.');
        }
        return $absolute;
    }

    private function validateSourcePath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        if ($path === '' || str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path)) {
            throw new ToolCallException('Use a relative path inside an approved backend source directory.');
        }
        $segments = array_values(array_filter(explode('/', $path), fn ($segment) => $segment !== ''));
        if (in_array('..', $segments, true) || in_array('.', $segments, true) || ! $segments) {
            throw new ToolCallException('Parent-directory and dot-segment paths are not allowed.');
        }
        $first = $segments[0];
        if (! in_array($first, self::SOURCE_ROOTS, true) && ! in_array($path, self::ROOT_FILES, true)) {
            throw new ToolCallException('That source path is outside the approved backend roots.');
        }
        if ($this->isExcludedPath($path)) {
            throw new ToolCallException('That source path is excluded from the MCP development surface.');
        }
        return implode('/', $segments);
    }

    private function isAllowedDirectory(string $relative): bool
    {
        try {
            $this->validateSourcePath($relative);
            return is_dir(base_path($relative));
        } catch (ToolCallException) {
            return false;
        }
    }

    private function isAllowedSourceFile(string $relative): bool
    {
        try {
            $this->validateSourcePath($relative);
        } catch (ToolCallException) {
            return false;
        }
        if (in_array($relative, self::ROOT_FILES, true)) {
            return true;
        }
        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        return in_array($extension, self::SOURCE_EXTENSIONS, true)
            && ! preg_match('/(?:^|\/)(?:\.env(?:\..*)?|.*\.(?:bak|backup|key|pem|p12|pfx|log|sqlite|db))$/i', $relative);
    }

    private function isExcludedPath(string $relative): bool
    {
        $parts = explode('/', str_replace('\\', '/', $relative));
        foreach ($parts as $part) {
            if (in_array(strtolower($part), self::EXCLUDED_DIRS, true) || str_starts_with($part, '.')) {
                return true;
            }
        }
        return (bool) preg_match('/(?:^|\/)(?:\.env(?:\..*)?|.*\.(?:bak|backup|key|pem|p12|pfx|log|sqlite|db))$/i', $relative);
    }

    private function isWithinRoot(string $absolute): bool
    {
        $root = realpath(base_path());
        return $root !== false && str_starts_with($absolute, $root.DIRECTORY_SEPARATOR);
    }

    private function relativePath(string $absolute): string
    {
        $root = rtrim(base_path(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        return str_replace(DIRECTORY_SEPARATOR, '/', substr($absolute, strlen($root)));
    }

    private function redact(string $text): string
    {
        $text = preg_replace('/-----BEGIN [A-Z ]*PRIVATE KEY-----.*?-----END [A-Z ]*PRIVATE KEY-----/s', '[REDACTED PRIVATE KEY]', $text) ?? $text;
        return preg_replace('/((?:api[_-]?key|client[_-]?secret|password|access[_-]?token|refresh[_-]?token)\\s*["\']?\\s*(?:=>|:|=)\\s*["\']?)[^"\'\\s,;]+/i', '$1[REDACTED]', $text) ?? $text;
    }

    private function containsCredentialMaterial(string $text): bool
    {
        return (bool) preg_match('/-----BEGIN [A-Z ]*PRIVATE KEY-----|\b(?:sk_live_|sk_test_|ghp_|github_pat_|xox[baprs]-|AIzaSy)[A-Za-z0-9_\-]{12,}/', $text);
    }

    private function audited(string $tool, array $arguments, callable $callback): array
    {
        try {
            $result = $callback();
            app(McpAuditLogger::class)->record($tool, $arguments, 'ok');
            return $result;
        } catch (Throwable $exception) {
            app(McpAuditLogger::class)->record($tool, $arguments, 'error');
            if ($exception instanceof ToolCallException) {
                throw $exception;
            }
            report($exception);
            throw new ToolCallException('The requested developer MCP operation failed.');
        }
    }
}
