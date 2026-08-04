<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Helpers\HttpClient;
use PHPUnit\Framework\TestCase;

class HomepageTest extends TestCase
{
    private string $baseUrl;
    private HttpClient $client;

    protected function setUp(): void
    {
        $this->baseUrl = env('TEST_BASE_URL', 'http://127.0.0.1:8000');
        $this->client = new HttpClient();

        if (!$this->isServerRunning()) {
            $this->markTestSkipped('The application server is not running. Start it with: php -S 127.0.0.1:8000');
        }
    }

    public function testItCanVisitHomepageAndSeeRelevantData(): void
    {
        $response = $this->client->get($this->baseUrl . '/index.php');

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('Bug', $response['content']);
        self::assertStringContainsString('Manage', $response['content']);
        self::assertStringContainsString('iXludaTech', $response['content']);
        self::assertStringContainsString('Total Reports', $response['content']);
    }

    public function testHomepageRendersACsrfToken(): void
    {
        $response = $this->client->get($this->baseUrl . '/index.php');

        self::assertMatchesRegularExpression(
            '/name="csrf_token"\s+value="[a-f0-9]{64}"/',
            $response['content']
        );
    }

    public function testItCanFilterByStatus(): void
    {
        $response = $this->client->get($this->baseUrl . '/index.php?status=new');

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('Filter', $response['content']);
    }

    private function isServerRunning(): bool
    {
        try {
            $response = $this->client->get($this->baseUrl . '/index.php');
            return $response['statusCode'] > 0;
        } catch (\Throwable) {
            return false;
        }
    }
}
