<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Exporter;
use PHPUnit\Framework\TestCase;

class ExporterTest extends TestCase
{
    public function testItBuildsCsvWithHeaderAndRows(): void
    {
        $csv = Exporter::csv([
            ['id' => 1, 'email' => 'a@b.com'],
            ['id' => 2, 'email' => 'c@d.com'],
        ]);

        self::assertStringStartsWith("id,email\n", $csv);
        self::assertStringContainsString("1,a@b.com", $csv);
        self::assertStringContainsString("2,c@d.com", $csv);
    }

    public function testItDefaultsColumnsToFirstRowKeys(): void
    {
        $csv = Exporter::csv([['a' => 1, 'b' => 2]]);

        self::assertStringStartsWith("a,b\n", $csv);
        self::assertStringContainsString("1,2", $csv);
    }

    public function testItEscapesCommasInValues(): void
    {
        $csv = Exporter::csv([['message' => 'hello, world']]);

        self::assertStringContainsString('"hello, world"', $csv);
    }

    public function testItBuildsPrettyJson(): void
    {
        $json = Exporter::json([['id' => 1, 'status' => 'new']], true);

        self::assertStringContainsString('"id": 1', $json);
        self::assertJson($json);
    }

    public function testItBuildsCompactJson(): void
    {
        $json = Exporter::json([['id' => 1]], false);

        self::assertSame('[{"id":1}]', $json);
    }
}
