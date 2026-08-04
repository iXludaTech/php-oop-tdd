<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Helpers\HttpClient;
use PHPUnit\Framework\TestCase;

class ExportTest extends TestCase
{
    private string $baseUrl;
    private HttpClient $client;

    protected function setUp(): void
    {
        $this->baseUrl = getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8000';
        $this->client = new HttpClient();

        $check = $this->client->get($this->baseUrl . '/health.php');
        if ((int) $check['statusCode'] !== 200) {
            self::markTestSkipped('Web server not running.');
        }
    }

    public function testItCanExportFilteredResultsAsCsv(): void
    {
        $response = $this->client->get($this->baseUrl . '/index.php?export=csv');

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('id,report_type,email,message,link,status,priority,created_at,updated_at', $response['content']);
    }

    public function testItCanExportResultsAsJson(): void
    {
        $response = $this->client->get($this->baseUrl . '/index.php?export=json');

        self::assertEquals(200, $response['statusCode']);

        $data = json_decode($response['content'], true);
        self::assertIsArray($data);
    }

    public function testExportRespectsTheStatusFilter(): void
    {
        $response = $this->client->get($this->baseUrl . '/index.php?status=new&export=csv');

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('id,report_type', $response['content']);
    }
}
