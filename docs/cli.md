# CLI Commands

DevKit commands are registered with Moodle's native CLI (Moodle 5.3+).

Run them from your Moodle root:

```bash
./bin/moodle list local:devkit
./bin/moodle local:devkit:lint --help
```

All examples below assume you are in the Moodle root directory.

## Commands

### `local:devkit:plugins:list`

List installed plugins.

```bash
./bin/moodle local:devkit:plugins:list
./bin/moodle local:devkit:plugins:list --json
./bin/moodle local:devkit:plugins:list --include-standard
```

Options:

- `--json` - output JSON.
- `--include-standard` - include Moodle standard plugins.

### `local:devkit:database:show`

List all database tables, or tables for a specific plugin component.

```bash
./bin/moodle local:devkit:database:show
./bin/moodle local:devkit:database:show mod_forum
./bin/moodle local:devkit:database:show mod_assign --format=json
```

Arguments / options:

- `component` (optional) - component name (for example `mod_forum`).
- `--format` - `table` (default) or `json`.

### `local:devkit:database:table`

Get detailed info (fields, indexes, keys) for a specific database table.

```bash
./bin/moodle local:devkit:database:table forum
./bin/moodle local:devkit:database:table assign --format=json
```

Arguments / options:

- `tablename` (required).
- `--format` - `table` (default) or `json`.

### `local:devkit:database:format`

Format the `db/install.xml` file for a plugin.

```bash
./bin/moodle local:devkit:database:format mod_forum
```

Arguments:

- `component` (required).

### `local:devkit:lint`

Run linters on paths.

```bash
./bin/moodle local:devkit:lint public/local/devkit/
./bin/moodle local:devkit:lint public/mod/assign/ --format=json
./bin/moodle local:devkit:lint public/local/devkit/ --linters=phpcs --linters=phplint
./bin/moodle local:devkit:lint public/local/devkit/ --relative
./bin/moodle local:devkit:lint public/local/devkit/ --displaycomponent
./bin/moodle local:devkit:lint public/local/devkit/ --rules=/moodle\.Commenting/ --rules=no-unused-vars
./bin/moodle local:devkit:lint public/local/devkit/ --format=github
```

Arguments / options:

- `paths` (required in practice) - files or directories to lint (absolute or relative to Moodle root).
- `--format` - `text` (default), `json`, `jsonl`, or `github`.
- `--decorate` / `--no-decorate` - add `file://` links in text output.
- `--progress` / `--no-progress` - show/hide progress indicator.
- `--relative` - output paths relative to Moodle root.
- `--displaycomponent` - include component name in output.
- `--rules` - filter issues by rule (case-insensitive substring, or `/pattern/flags` regex). Can be repeated.
- `--linters` - linters to run. Can be repeated. Defaults to all available linters.

Available linters (default set): `eslint`, `jsdoc`, `lang`, `mustachelint`, `phpcs`, `phpdoc`, `phplint`, `phpstan`, `stylelint`, `xmldb`.

### `local:devkit:format`

Format code files with an opinionated code-style.

```bash
./bin/moodle local:devkit:format public/local/devkit/classes/
./bin/moodle local:devkit:format public/local/devkit/classes/command/format.php
./bin/moodle local:devkit:format public/mod/assign/ public/lang/en/
```

Arguments / options:

- `paths` - files or directories to format.
- `--batch-size` - number of files per formatter batch (default: `50`).

Formatting pipeline:

| Extension | Formatters |
|-----------|------------|
| `.php` | Pint → PHPCBF |
| `.css`, `.scss` | Biome → Stylelint |
| `.js`, `.jsx`, `.ts`, `.tsx` | Biome → ESLint |
| `db/install.xml` | XMLDB |

Ignored paths: `.git/`, `amd/build/`, `js/esm/build/`, `node_modules/`, `tests/fixtures/`, `vendor/`.

### `local:devkit:env`

Show the current Moodle environment (also available as `env` alias).

```bash
./bin/moodle local:devkit:env
./bin/moodle env
```

### `local:devkit:mcp:serve`

Start the MCP server (stdio). See [MCP docs](mcp.md).
