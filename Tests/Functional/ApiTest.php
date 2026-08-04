<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Helpers\DbQueryBuilderFactory;
use App\Helpers\HttpClient;
use App\Repository\BugReportRepository;
use PHPUnit\Framework\TestCase;

class ApiTest extends TestCase
{
    private string $baseUrl;
    private HttpClient $client;
    private int $createdId = 0;
    private int $activityStartId = 0;

    protected function setUp(): void
    {
        $this->baseUrl = getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8000';
        $this->client = new HttpClient();

        $check = $this->client->get($this->baseUrl . '/health.php');
        if ((int) $check['statusCode'] !== 200) {
            self::markTestSkipped('Web server not running.');
        }

        $queryBuilder = DbQueryBuilderFactory::make();
        $rows = $queryBuilder->raw('SELECT MAX(id) AS max_id FROM activities')->get();
        $this->activityStartId = (int) ($rows[0]->max_id ?? 0);
    }

    protected function tearDown(): void
    {
        if ($this->createdId > 0) {
            $queryBuilder = DbQueryBuilderFactory::make();
            $repository = new BugReportRepository($queryBuilder);

            $report = $repository->find($this->createdId);
            if ($report !== null) {
                $repository->delete($report);
            }
        }

        DbQueryBuilderFactory::make()
            ->raw('DELETE FROM activities WHERE id > ' . $this->activityStartId)
            ->affected();
    }

    public function testItListsReportsAsJson(): void
    {
        $response = $this->client->get($this->baseUrl . '/api/reports.php');

        self::assertEquals(200, $response['statusCode']);

        $data = json_decode($response['content'], true);
        self::assertIsArray($data);
    }

    public function testItReturns404ForAMissingReport(): void
    {
        $response = $this->client->get($this->baseUrl . '/api/reports.php?id=999999999');

        self::assertEquals(404, $response['statusCode']);
    }

    public function testItCanCreateAReportViaJson(): void
    {
        $response = $this->client->json($this->baseUrl . '/api/reports.php', [
            'report_type' => 'video',
            'email' => 'api-test@example.com',
            'message' => 'Created through the JSON API in ApiTest.',
            'status' => 'new',
            'priority' => 'high',
        ]);

        self::assertEquals(201, $response['statusCode']);

        $data = json_decode($response['content'], true);
        self::assertSame('video', $data['report']['report_type']);
        self::assertSame('api-test@example.com', $data['report']['email']);

        $this->createdId = (int) $data['report']['id'];
    }

    public function testItReturns422ForAnInvalidPayload(): void
    {
        $response = $this->client->json($this->baseUrl . '/api/reports.php', [
            'report_type' => 'video',
            'email' => 'not-an-email',
            'message' => 'short',
            'status' => 'new',
            'priority' => 'high',
        ]);

        self::assertEquals(422, $response['statusCode']);

        $data = json_decode($response['content'], true);
        self::assertArrayHasKey('errors', $data);
    }
}
