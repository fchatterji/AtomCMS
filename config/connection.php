<?php

/*
 * Opens the database connection ($connection) from the DB_* settings in .env
 * or the real environment. See .env.example.
 */

require_once __DIR__ . '/../functions/env.php';
require_once __DIR__ . '/../functions/db.php';

env_load(dirname(__DIR__) . '/.env');

try {
    $connection = db_connect(db_config_from_env(dirname(__DIR__)));
} catch (PDOException | InvalidArgumentException $exception) {
    error_log('AtomCMS: database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Could not connect to the database.');
}
