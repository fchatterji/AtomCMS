<?php

declare(strict_types=1);

namespace AtomCms\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DbTest extends TestCase
{
    public function testDefaultsToSqliteFileInsideProject(): void
    {
        $config = db_config([], '/srv/atomcms/');

        $this->assertSame('sqlite', $config['driver']);
        $this->assertSame('sqlite:/srv/atomcms/database/atomcms.sqlite', $config['dsn']);
        $this->assertNull($config['user']);
    }

    public function testKeepsAbsoluteAndInMemorySqlitePaths(): void
    {
        $this->assertSame('sqlite:/data/cms.sqlite', db_config(['DB_PATH' => '/data/cms.sqlite'], '/srv')['dsn']);
        $windowsPath = 'C:\\data\\cms.sqlite';
        $this->assertSame('sqlite:' . $windowsPath, db_config(['DB_PATH' => $windowsPath], '/srv')['dsn']);
        $this->assertSame('sqlite::memory:', db_config(['DB_PATH' => ':memory:'], '/srv')['dsn']);
    }

    public function testBuildsMysqlDsn(): void
    {
        $config = db_config(
            [
                'DB_DRIVER' => 'MySQL',
                'DB_HOST' => 'db',
                'DB_PORT' => '3307',
                'DB_NAME' => 'cms',
                'DB_USER' => 'editor',
                'DB_PASSWORD' => 'pw',
            ],
            '/srv'
        );

        $this->assertSame(
            [
                'driver' => 'mysql',
                'dsn' => 'mysql:host=db;port=3307;dbname=cms;charset=utf8mb4',
                'user' => 'editor',
                'password' => 'pw',
            ],
            $config
        );
    }

    public function testMysqlDefaults(): void
    {
        $config = db_config(['DB_DRIVER' => 'mysql'], '/srv');

        $this->assertSame('mysql:host=127.0.0.1;port=3306;dbname=atomcms;charset=utf8mb4', $config['dsn']);
        $this->assertSame('atomcms', $config['user']);
        $this->assertSame('', $config['password']);
    }

    public function testRejectsUnknownDriver(): void
    {
        $this->expectException(InvalidArgumentException::class);

        db_config(['DB_DRIVER' => 'oracle'], '/srv');
    }

    public function testSplitsSqlScriptIntoStatements(): void
    {
        $sql = "-- comment; with a semicolon\nCREATE TABLE a (\n    id INT\n);\n\n"
            . "INSERT INTO a VALUES (1);\nINSERT INTO b VALUES ('x; y')\n";

        $this->assertSame(
            ["CREATE TABLE a (\n    id INT\n)", 'INSERT INTO a VALUES (1)', "INSERT INTO b VALUES ('x; y')"],
            sql_split_statements($sql)
        );
    }

    public function testSchemaFilesDefineTheSameTables(): void
    {
        $root = dirname(__DIR__);
        $tables = static function (string $file): array {
            preg_match_all('/^CREATE TABLE (\w+)/m', (string) file_get_contents($file), $matches);

            return $matches[1];
        };

        $this->assertSame(['settings', 'users', 'pages'], $tables($root . '/database/schema.sqlite.sql'));
        $this->assertSame(['settings', 'users', 'pages'], $tables($root . '/database/schema.mysql.sql'));
    }
}
