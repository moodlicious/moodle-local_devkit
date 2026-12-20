# MCP Server

Model Context Protocol server for AI coding agents (like Cursor, Claude, etc.).

Uses `mcp/sdk` (v0.4.0).

## Setup

Add to your `mcp.json`:

```json
{
    "mcpServers": {
        "moodle-devkit": {
            "command": "/full/path/to/moodle/bin/moodle",
            "args": [
                "local:devkit:mcp:serve"
            ]
        }
    }
}
```

Start via CLI:

```bash
./bin/moodle local:devkit:mcp:serve
```

Runs on stdio (bidirectional JSON-RPC).

## Tools

| Tool | Description | Params |
|------|-------------|--------|
| `list_plugins` | List installed plugins | `includestandardplugins` (bool) |
| `db_show_tables` | Show database tables, all or for a specific plugin | `component` (string, optional, e.g. `mod_assign`) |
| `db_get_table` | Get fields, indexes and keys of a specific table | `tablename` (string, e.g. `forum`) |
| `list_linters` | List available linters | - |
| `lint_files` | Run linters on paths | `paths` (string[]), `linters` (string[], optional) |
| `env_overview` | Show Moodle environment overview | - |

## In This Plugin

These same MCP tools back the [CLI commands](cli.md) and are also used by the [internal API](development.md).
