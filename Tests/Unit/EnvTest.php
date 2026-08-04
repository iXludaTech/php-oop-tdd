<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Env;
use PHPUnit\Framework\TestCase;

class EnvTest extends TestCase
{
    private string $tempFile;

    protected function setUp(): void
    {
        Env::clear();
        $this->tempFile = tempnam(sys_get_temp_dir(), 'env_');
        file_put_contents($this->tempFile, implode("\n", [
            '# A comment line',
            'APP_NAME=Bug Tracker',
            'APP_DEBUG=true',
            'APP_EMPTY=',
            "GREETING='hello world'",
            '',
            'QUOTED="value with spaces"',
            'URL=https://example.com # inline comment',
        ]));
    }

    protected function tearDown(): void
    {
        @unlink($this->tempFile);
    }

    public function testItLoadsEnvironmentVariables(): void
    {
        Env::load($this->tempFile);

        self::assertSame('Bug Tracker', Env::get('APP_NAME'));
        self::assertTrue(Env::get('APP_DEBUG'));
        self::assertSame('hello world', Env::get('GREETING'));
        self::assertSame('value with spaces', Env::get('QUOTED'));
    }

    public function testItSupportsDefaultValues(): void
    {
        self::assertSame('fallback', Env::get('UNDEFINED_KEY', 'fallback'));
    }

    public function testItLoadsMissingFileWithoutError(): void
    {
        Env::load(sys_get_temp_dir() . '/does-not-exist.env');

        self::assertSame([], Env::all());
    }
}
