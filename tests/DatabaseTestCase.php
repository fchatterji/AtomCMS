<?php

declare(strict_types=1);

namespace AtomCms\Tests;

use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Gives each test a fresh in-memory SQLite database built from the real schema and seed.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $db;

    protected function setUp(): void
    {
        $root = dirname(__DIR__);
        $this->db = db_connect(db_config(['DB_DRIVER' => 'sqlite', 'DB_PATH' => ':memory:'], $root));

        db_run_sql_file($this->db, $root . '/database/schema.sqlite.sql');
        db_run_sql_file($this->db, $root . '/database/seed.sql');

        $statement = $this->db->prepare(
            'INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)'
        );
        $statement->execute(['Ada', 'Lovelace', 'ada@example.com', password_hash('secret', PASSWORD_DEFAULT)]);
        $statement->execute(['Zed', 'Last', 'zed@example.com', password_hash('other', PASSWORD_DEFAULT)]);
    }
}
