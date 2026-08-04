<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\App;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ApplicationTest extends TestCase
{
    public function testItCanGetInstanceOfApplication(): void
    {
        self::assertInstanceOf(App::class, new App());
    }

    public function testItCanGetBasicApplicationDatasetFromAppClass(): void
    {
        $application = new App();

        self::assertTrue($application->isRunningFromConsole());
        self::assertSame('test', $application->getEnvironment());
        self::assertNotNull($application->getLogPath());
        self::assertInstanceOf(DateTimeImmutable::class, $application->getServerTime());
        self::assertNotEmpty($application->getVersion());
    }

    public function testItClampsPerPageToAReasonableRange(): void
    {
        $application = new App();

        self::assertGreaterThanOrEqual(5, $application->getPerPage());
        self::assertLessThanOrEqual(50, $application->getPerPage());
    }
}
