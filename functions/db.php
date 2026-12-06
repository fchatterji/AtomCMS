<?php

declare(strict_types=1);

/**
 * Build PDO connection settings from DB_* environment values.
 *
 * DB_DRIVER is "sqlite" (default, file at DB_PATH relative to $root) or "mysql"
 * (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD).
 *
 * @param array<string, string> $env
 * @return array{driver: string, dsn: string, user: ?string, password: ?string}
 */
function db_config(array $env, string $root): array
{
    $driver = strtolower(($env['DB_DRIVER'] ?? '') ?: 'sqlite');

    if ($driver === 'sqlite') {
        $path = ($env['DB_PATH'] ?? '') ?: 'database/atomcms.sqlite';
        if ($path !== ':memory:' && !db_is_absolute_path($path)) {
            $path = rtrim($root, '/\\') . '/' . $path;
        }

        return ['driver' => 'sqlite', 'dsn' => 'sqlite:' . $path, 'user' => null, 'password' => null];
    }

    if ($driver === 'mysql') {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            ($env['DB_HOST'] ?? '') ?: '127.0.0.1',
            ($env['DB_PORT'] ?? '') ?: '3306',
            ($env['DB_NAME'] ?? '') ?: 'atomcms'
        );

        return [
            'driver' => 'mysql',
            'dsn' => $dsn,
            'user' => ($env['DB_USER'] ?? '') ?: 'atomcms',
            'password' => $env['DB_PASSWORD'] ?? '',
        ];
    }

    throw new InvalidArgumentException('Unsupported DB_DRIVER "' . $driver . '" (use sqlite or mysql)');
}

/**
 * Read the DB_* settings from the environment (see env_load()).
 *
 * @return array{driver: string, dsn: string, user: ?string, password: ?string}
 */
function db_config_from_env(string $root): array
{
    $env = [];
    foreach (['DB_DRIVER', 'DB_PATH', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $key) {
        $env[$key] = env_get($key);
    }

    return db_config($env, $root);
}

function db_is_absolute_path(string $path): bool
{
    return str_starts_with($path, '/')
        || str_starts_with($path, '\\')
        || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1;
}

/**
 * Open a PDO connection that throws on errors and returns associative arrays.
 *
 * @param array{driver: string, dsn: string, user: ?string, password: ?string} $config
 */
function db_connect(array $config): PDO
{
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    if ($config['driver'] === 'mysql') {
        $options[PDO::ATTR_EMULATE_PREPARES] = false;
    }

    return new PDO($config['dsn'], $config['user'], $config['password'], $options);
}

/**
 * Split an SQL script into statements. Statements end with a semicolon at the end
 * of a line; lines starting with "--" are comments.
 *
 * @return list<string>
 */
function sql_split_statements(string $sql): array
{
    $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
    $parts = preg_split('/;\s*$/m', $sql) ?: [];

    return array_values(array_filter(array_map('trim', $parts), static fn (string $part): bool => $part !== ''));
}

/**
 * Execute every statement of an SQL file.
 */
function db_run_sql_file(PDO $db, string $path): void
{
    $sql = is_file($path) ? file_get_contents($path) : false;
    if ($sql === false) {
        throw new RuntimeException('Could not read ' . $path);
    }

    foreach (sql_split_statements($sql) as $statement) {
        $db->exec($statement);
    }
}
