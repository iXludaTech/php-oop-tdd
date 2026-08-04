<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\LoggerInterface;
use App\Exception\InvalidLogLevelArgument;
use App\Helpers\App;
use App\Logger\Logger;
use App\Logger\LogLevel;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class LoggerTest extends TestCase
{
    private Logger $logger;

    protected function setUp(): void
    {
        $this->logger = new Logger();
    }

    public function testItImplementsTheLoggerInterface(): void
    {
        self::assertInstanceOf(LoggerInterface::class, $this->logger);
    }

    public function testItCanCreateDifferentTypesOfLogLevel(): void
    {
        $this->logger->info('Testing Info logs');
        $this->logger->error('Testing Error logs');
        $this->logger->log(LogLevel::ALERT, 'Testing Alert logs');

        $app = new App();
        $fileName = sprintf(
            '%s/%s-%s.log',
            $app->getLogPath(),
            $app->getEnvironment(),
            (new DateTimeImmutable())->format('j.n.Y')
        );

        self::assertFileExists($fileName);

        $contentOfLogFile = (string) file_get_contents($fileName);
        self::assertStringContainsString('Testing Info logs', $contentOfLogFile);
        self::assertStringContainsString('Testing Error logs', $contentOfLogFile);
        self::assertStringContainsString(strtoupper(LogLevel::ALERT), $contentOfLogFile);

        unlink($fileName);
        self::assertFileDoesNotExist($fileName);
    }

    public function testItThrowsInvalidLogLevelArgumentExceptionWhenGivenAWrongLogLevel(): void
    {
        self::expectException(InvalidLogLevelArgument::class);

        $this->logger->log('invalid', 'Testing invalid log level');
    }
}
