<?php

declare(strict_types=1);

namespace AtomCms\Tests;

use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    private string $file = '';

    protected function tearDown(): void
    {
        putenv('ATOMCMS_TEST_NEW');
        putenv('ATOMCMS_TEST_EXISTING');
        if ($this->file !== '' && is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testParsesKeyValueLinesCommentsAndQuotes(): void
    {
        $contents = "# comment\n\nDB_DRIVER=mysql\nexport DB_HOST = db.local \r\n"
            . "DB_PASSWORD=\"with spaces # and hash\"\nDB_NAME='single'\nEMPTY=\nnot a pair\n1BAD=x\n";

        $this->assertSame(
            [
                'DB_DRIVER' => 'mysql',
                'DB_HOST' => 'db.local',
                'DB_PASSWORD' => 'with spaces # and hash',
                'DB_NAME' => 'single',
                'EMPTY' => '',
            ],
            env_parse($contents)
        );
    }

    public function testValueMayContainEqualsSign(): void
    {
        $this->assertSame(['KEY' => 'a=b=c'], env_parse('KEY=a=b=c'));
    }

    public function testLoadKeepsVariablesAlreadyInTheEnvironment(): void
    {
        putenv('ATOMCMS_TEST_EXISTING=from-environment');
        $this->file = (string) tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($this->file, "ATOMCMS_TEST_EXISTING=from-file\nATOMCMS_TEST_NEW=loaded\n");

        env_load($this->file);

        $this->assertSame('from-environment', env_get('ATOMCMS_TEST_EXISTING'));
        $this->assertSame('loaded', env_get('ATOMCMS_TEST_NEW'));
    }

    public function testLoadIgnoresMissingFile(): void
    {
        env_load(sys_get_temp_dir() . '/atomcms-does-not-exist.env');

        $this->assertSame('fallback', env_get('ATOMCMS_TEST_NEW', 'fallback'));
    }

    public function testGetFallsBackWhenEmpty(): void
    {
        putenv('ATOMCMS_TEST_NEW=');

        $this->assertSame('default', env_get('ATOMCMS_TEST_NEW', 'default'));
    }
}
