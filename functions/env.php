<?php

declare(strict_types=1);

/**
 * Parse the contents of a .env file into a key => value array.
 *
 * Supports KEY=VALUE lines, blank lines, # comments, an optional "export " prefix
 * and values wrapped in single or double quotes.
 *
 * @return array<string, string>
 */
function env_parse(string $contents): array
{
    $values = [];

    foreach (preg_split('/\R/', $contents) ?: [] as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = ltrim(substr($line, 7));
        }

        $separator = strpos($line, '=');
        if ($separator === false) {
            continue;
        }

        $key = trim(substr($line, 0, $separator));
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
            continue;
        }

        $values[$key] = env_unquote(trim(substr($line, $separator + 1)));
    }

    return $values;
}

/**
 * Strip matching surrounding quotes from a .env value.
 */
function env_unquote(string $value): string
{
    $length = strlen($value);
    if ($length >= 2) {
        $first = $value[0];
        if (($first === '"' || $first === "'") && $value[$length - 1] === $first) {
            return substr($value, 1, -1);
        }
    }

    return $value;
}

/**
 * Load a .env file into the process environment.
 *
 * Variables that are already set in the real environment win over the file.
 * A missing file is not an error: the real environment may hold everything.
 */
function env_load(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Could not read ' . $path);
    }

    foreach (env_parse($contents) as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

/**
 * Read an environment variable, falling back to $default when it is unset or empty.
 */
function env_get(string $key, string $default = ''): string
{
    $value = getenv($key);

    return ($value === false || $value === '') ? $default : $value;
}
