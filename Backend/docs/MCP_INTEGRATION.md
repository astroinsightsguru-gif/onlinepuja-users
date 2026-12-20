# OnlinePuja private MCP integration

The backend exposes a Streamable HTTP MCP endpoint at `https://onlinepuja.live/api/mcp`. Private MCP clients can use revocable bearer tokens, while Gemini Developer Mode can use the pre-registered OAuth client credentials flow.

## Deploy prerequisites

The MCP endpoint uses the Laravel HTTP stack already present in the application and does not add Composer dependencies. The OAuth routes and tool tables are included in the source migration.

Run the new database migration during the normal deployment window:

```sh
php artisan migrate --force
```

The migration creates token and audit tables. Protect the database and backups as they contain access metadata and tool audit history. Raw bearer tokens are never stored in the database.

## Connect Gemini Developer Mode

Create a Gemini OAuth client with read-only access:

```sh
php artisan mcp:oauth-client-create "Gemini Developer Mode" --scopes=growth.read
```

For the festival campaign preview tool, grant both scopes:

```sh
php artisan mcp:oauth-client-create "Gemini Campaign Preview" --scopes=growth.read,growth.preview
```

In Gemini Developer Mode, enter the MCP URL `https://onlinepuja.live/api/mcp`, then enter the generated Client ID and Client secret in Additional settings. The authorization server issues one-hour access tokens. Store the client secret securely; it is shown only once. Revoke the OAuth client by its record ID:

```sh
php artisan mcp:oauth-client-revoke 1
```

## Create a bearer credential for private clients

Create a read-only token:

```sh
php artisan mcp:token-create "My private agent" --scopes=growth.read --expires=90
```

For the festival campaign preview tool, grant both scopes:

```sh
php artisan mcp:token-create "Campaign agent" --scopes=growth.read,growth.preview --expires=90
```

Copy the bearer token from the command output into the agent's secret store. The secret is only displayed once. Revoke it by token ID:

```sh
php artisan mcp:token-revoke 1
```

## Available tools

| Tool | Scope | Effect |
| --- | --- | --- |
| `growth_overview` | `growth.read` | Returns aggregate Growth OS counts |
| `list_open_seo_issues` | `growth.read` | Lists a bounded set of open SEO findings |
| `list_content_plans` | `growth.read` | Lists bounded content plan metadata |
| `preview_festival_campaign` | `growth.read` + `growth.preview` | Builds a preview package without scheduling or sending it |

Requests are audited by token, tool, client name when supplied, status, and redacted arguments. These tools do not expose customer records or execute publishing, messaging, or other write actions.

## Connect an MCP client

Configure the client for a remote Streamable HTTP server with URL `https://onlinepuja.live/api/mcp` and an `Authorization: Bearer <token>` header. Store the token as a secret and never commit it to a config file or source control. The server negotiates the MCP protocol over the endpoint; clients should use their Streamable HTTP transport rather than legacy SSE.

The Gemini flow is machine-to-machine OAuth: it does not ask users to sign in individually. Keep credentials restricted to trusted agents.

## Developer and integration MCP

The separate developer surface is `https://onlinepuja.live/api/mcp/dev`. In Gemini Developer Mode, create another custom MCP connection for that URL. Generate a dedicated OAuth client on the VPS:

```sh
php artisan mcp:oauth-client-create "Gemini Developer MCP" --scopes=code.read,code.propose,integrations.read
```

Enter that command's Client ID and Client secret in Gemini's Additional settings. Keep the Growth Hub client and developer client separate so their permissions can be revoked independently.

The authorization server supports OAuth authorization code with PKCE for Gemini's redirect-based connection, plus client credentials for service agents. Gemini redirects are restricted to Google's official OAuth callback hosts and each callback is then bound exactly to its one-time authorization code. The consent page requires an OnlinePuja admin login and explicit approval. If Gemini asks you to sign in, use your OnlinePuja admin account. For another OAuth client, register its exact HTTPS callback with `--redirect-uri=https://client.example/callback` when creating the OAuth client.

The developer tools can list approved backend source files, search and read bounded source ranges, and report whether AI/social/platform integrations are configured. They never return credential values or contact third-party services for status checks. The `code.propose` scope lets an agent submit a bounded unified diff to a review queue; it does not grant direct file writes, shell access, migrations, or deployment.

Review proposals on the VPS:

```sh
php artisan mcp:proposal-list
php artisan mcp:proposal-show 12
php artisan mcp:proposal-review 12 approved --reviewer="Your Name"
php artisan mcp:proposal-export 12
```

Export writes a patch under `storage/app/mcp-proposals/` only. Inspect and apply it from a development worktree using your normal code review and deployment process. Approval marks the proposal as approved; it never applies the patch automatically. Pass `rejected` instead of `approved` to reject a pending proposal. Revoke the developer OAuth client with its record ID using `mcp:oauth-client-revoke`.

Developer tools:

| Tool | Scope | Effect |
| --- | --- | --- |
| `list_backend_files` | `code.read` | Lists bounded paths under approved source directories |
| `search_backend_code` | `code.read` | Searches source text with bounded results |
| `read_backend_file` | `code.read` | Reads bounded source line ranges with secret redaction |
| `get_code_proposal` | `code.read` | Reads proposals created by the same OAuth client token |
| `integration_catalog` | `integrations.read` | Reports configured flags and aggregate connected-account counts |
| `propose_code_change` | `code.propose` + `code.read` | Submits a bounded diff for human review |
