<?php

/**
 * Create (or reset) the database: schema, demo pages and one admin user.
 *
 * Usage: php bin/init-db.php
 * Reads DB_* and ADMIN_EMAIL / ADMIN_PASSWORD from .env or the environment.
 */

declare(strict_types=1);

require_once __DIR__ . '/../functions/env.php';
require_once __DIR__ . '/../functions/db.php';

$root = dirname(__DIR__);
env_load($root . '/.env');

$admin_email = env_get('ADMIN_EMAIL', 'admin@example.com');
$admin_password = env_get('ADMIN_PASSWORD');
if ($admin_password === '') {
    fwrite(STDERR, "ADMIN_PASSWORD is not set. Copy .env.example to .env and set it.\n");
    exit(1);
}

$config = db_config_from_env($root);
$db = db_connect($config);

db_run_sql_file($db, $root . '/database/schema.' . $config['driver'] . '.sql');
db_run_sql_file($db, $root . '/database/seed.sql');

$statement = $db->prepare('INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)');
$statement->execute(['Admin', 'User', $admin_email, password_hash($admin_password, PASSWORD_DEFAULT)]);

echo 'Database ready (' . $config['driver'] . '). Admin login: ' . $admin_email . PHP_EOL;
