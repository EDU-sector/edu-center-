<?php
declare(strict_types=1);

/**
 * Minimal .env loader (no Composer needed).
 *
 * Reads KEY=VALUE lines from <project root>/.env and exposes them through
 * getEnvValue(). Real environment variables always win over the file, so
 * hosting platforms such as Render keep working unchanged.
 */

function envFileValues(): array
{
    static $values = null;
    if ($values !== null) {
        return $values;
    }

    $values = [];
    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($path) || !is_readable($path)) {
        return $values;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        if (strncmp($line, 'export ', 7) === 0) {
            $line = ltrim(substr($line, 7));
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
            continue;
        }

        if (preg_match('/^(["\'])(.*?)\1\s*(?:#.*)?$/', $val, $m)) {
            $val = $m[2];                      // quoted value (inline comment after the quote is ignored)
        } else {
            // unquoted: strip a trailing inline comment, e.g.  KEY=value # comment
            $val = trim(preg_replace('/\s+#.*$/', '', $val) ?? $val);
        }
        $values[$key] = $val;
    }

    return $values;
}

function getEnvValue(string $key, string $default = ''): string
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return (string) $value;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }

    $file = envFileValues();
    if (isset($file[$key]) && $file[$key] !== '') {
        return $file[$key];
    }

    return $default;
}
