<?php

/**
 * Laravel TOML Environment Loader
 *
 * Loads environment variables from a TOML file (e.g., /etc/booking/booking.toml)
 * instead of .env. Called early in the bootstrap process.
 *
 * Usage:
 *   1. Add to bootstrap/app.php before Application is created:
 *      require_once __DIR__.'/load-toml-env.php';
 *   2. Set ENV_TOML_PATH env var (via systemd or shell):
 *      Environment="ENV_TOML_PATH=/etc/booking/booking.toml"
 *   3. Create the TOML file with your config.
 *
 * The file path can also be set via a constant in index.php/artisan:
 *   define('ENV_TOML_PATH', '/etc/booking/booking.toml');
 */

if (function_exists('load_toml_env')) {
    return; // Already loaded
}

function load_toml_env(): void
{
    $tomlPath = getenv('ENV_TOML_PATH') ?? constant('ENV_TOML_PATH' ?? '');

    if (! $tomlPath) {
        return; // No TOML path configured, fall back to .env
    }

    $tomlPath = realpath($tomlPath);

    if (! $tomlPath || ! is_file($tomlPath) || ! is_readable($tomlPath)) {
        return; // File doesn't exist or isn't readable, fall back to .env
    }

    $content = file_get_contents($tomlPath);

    if ($content === false) {
        return;
    }

    $data = parse_toml($content);

    if (! is_array($data)) {
        return;
    }

    // Flatten nested arrays with dot notation: [database.host] -> DB_DATABASE_HOST
    $flat = flatten_toml($data);

    foreach ($flat as $key => $value) {
        $envKey = strtoupper(str_replace('.', '_', $key));

        // Only set if not already defined in environment (systemd/env vars win)
        if (! isset($_ENV[$envKey]) && ! isset($_SERVER[$envKey]) && getenv($envKey) === false) {
            $_ENV[$envKey] = $value;
            $_SERVER[$envKey] = $value;
            putenv("$envKey=$value");
        }
    }
}

/**
 * Simple TOML parser for our use case (no external dependency).
 * Handles: key = value, arrays, inline tables, basic types.
 */
function parse_toml(string $toml): array
{
    $result = [];
    $currentTable = &$result;
    $tableStack = [&$result];

    foreach (explode("\n", $toml) as $lineNum => $line) {
        $line = trim($line);

        // Skip empty lines and comments
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        // Table header: [section] or [section.subsection]
        if ($line[0] === '[') {
            if ($line[strlen($line) - 1] !== ']') {
                continue; // Malformed, skip
            }

            $tableName = trim(substr($line, 1, -1), ' .');
            $parts = explode('.', $tableName);

            // Reset to root
            $currentTable = &$result;
            $tableStack = [&$result];

            // Navigate/create nested tables
            foreach ($parts as $part) {
                $part = trim($part);
                if (! isset($currentTable[$part]) || ! is_array($currentTable[$part])) {
                    $currentTable[$part] = [];
                }
                $currentTable = &$currentTable[$part];
                $tableStack[] = &$currentTable;
            }
            continue;
        }

        // Key-value pair: key = value
        if (strpos($line, '=') !== false) {
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $key = trim($key, '"\'');
            $value = parse_toml_value(trim($value));
            $currentTable[$key] = $value;
        }
    }

    return $result;
}

function parse_toml_value(string $value): mixed
{
    $value = trim($value);

    // Remove inline comments
    if (strpos($value, '#') !== false) {
        $value = trim(substr($value, 0, strpos($value, '#')));
    }

    // Boolean
    if (in_array(strtolower($value), ['true', 'false'], true)) {
        return strtolower($value) === 'true';
    }

    // Null
    if (strtolower($value) === 'null' || $value === '') {
        return null;
    }

    // Integer
    if (preg_match('/^-?\d+$/', $value)) {
        return (int) $value;
    }

    // Float
    if (preg_match('/^-?\d*\.\d+$/', $value)) {
        return (float) $value;
    }

    // String (quoted)
    if (preg_match('/^["\'](.*)["\']$/', $value, $matches)) {
        return $matches[1];
    }

    // Array: [1, 2, "three"]
    if ($value[0] === '[' && $value[strlen($value) - 1] === ']') {
        $inner = trim(substr($value, 1, -1));
        if ($inner === '') {
            return [];
        }
        $items = [];
        $depth = 0;
        $current = '';
        for ($i = 0; $i < strlen($inner); $i++) {
            $char = $inner[$i];
            if ($char === '[' || $char === '{') {
                $depth++;
            } elseif ($char === ']' || $char === '}') {
                $depth--;
            } elseif ($char === ',' && $depth === 0) {
                $items[] = parse_toml_value(trim($current));
                $current = '';
                continue;
            }
            $current .= $char;
        }
        if ($current !== '') {
            $items[] = parse_toml_value(trim($current));
        }
        return $items;
    }

    // Inline table: { key = "value" }
    if ($value[0] === '{' && $value[strlen($value) - 1] === '}') {
        return parse_toml('[' . substr($value, 1, -1) . ']');
    }

    // Bare string (fallback)
    return $value;
}

function flatten_toml(array $data, string $prefix = ''): array
{
    $result = [];
    foreach ($data as $key => $value) {
        $newKey = $prefix ? $prefix . '.' . $key : $key;
        if (is_array($value) && ! has_numeric_keys($value)) {
            $result = array_merge($result, flatten_toml($value, $newKey));
        } else {
            $result[$newKey] = $value;
        }
    }
    return $result;
}

function has_numeric_keys(array $array): bool
{
    return array_keys($array) !== range(0, count($array) - 1);
}

// Auto-load if ENV_TOML_PATH is set
load_toml_env();