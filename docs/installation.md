# Installation

## Requirements

- Moodle 5.3+ (plugin version currently requires `2026040900`)
- PHP 8.3+
- Composer dependencies installed

## Install

1. Copy `local/devkit/` to your Moodle `local/` directory (or `public/local/devkit` in this repo layout).
2. Run `composer install` in `local/devkit/` to install deps.
3. Visit Site admin > Notifications to install.
4. Enable in Settings > Development > DevKit.

## Verify

From the Moodle root:

```bash
./bin/moodle list local:devkit
```

## Kill Switch

Set env var to disable the plugin without uninstalling:

```bash
export MDL_LOCAL_DEVKIT_DISABLE=1
```

The plugin also auto-disables during PHPUnit runs.

## Supported Moodle Branches

Tested in CI against Moodle 5.03 (see `.github/workflows/moodle-ci.yaml`).
