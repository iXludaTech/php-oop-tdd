<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Database\QueryBuilder;
use App\Entity\BugReport;
use App\Helpers\DbQueryBuilderFactory;
use App\Helpers\HttpClient;
use App\Repository\BugReportRepository;
use PHPUnit\Framework\TestCase;

class CrudTest extends TestCase
{
    private string $baseUrl;
    private string $cookieFile;
    private string $csrfToken;
    private QueryBuilder $queryBuilder;
    private BugReportRepository $repository;
    private HttpClient $client;
    private array $createdIds = [];
    private int $activityStartId = 0;

    protected function setUp(): void
    {
        $this->baseUrl = env('TEST_BASE_URL', 'http://127.0.0.1:8000');
        $this->client = new HttpClient();
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'cookies_');

        $this->queryBuilder = DbQueryBuilderFactory::make();
        $this->repository = new BugReportRepository($this->queryBuilder);
        $this->activityStartId = $this->currentMaxActivityId();

        if (!$this->isServerRunning()) {
            $this->markTestSkipped('The application server is not running. Start it with: php -S 127.0.0.1:8000');
        }

        $this->csrfToken = $this->fetchCsrfToken();
    }

    protected function tearDown(): void
    {
        @unlink($this->cookieFile);
        $this->cleanupCreated();
    }

    public function testItCanCreateReportUsingPostRequest(): BugReport
    {
        $postData = $this->getPostData(['add' => '1']);
        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('Bug report created successfully', $response['content']);

        $result = $this->repository->findBy([
            ['report_type', '=', 'audio'],
            ['link', '=', 'https://example.com'],
            ['email', '=', 'test@example.com'],
        ], 'id', 'DESC');

        $bugReport = $result[0] ?? null;
        self::assertInstanceOf(BugReport::class, $bugReport);
        self::assertSame('audio', $bugReport->getReportType());
        self::assertSame('https://example.com', $bugReport->getLink());
        self::assertSame('test@example.com', $bugReport->getEmail());

        $this->createdIds[] = $bugReport->getId();

        return $bugReport;
    }

    public function testItRejectsInvalidPayloadWithCSRF(): void
    {
        $postData = $this->getPostData([
            'add' => '1',
            'csrf_token' => 'invalid-token',
        ]);
        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('security token is invalid', $response['content']);
    }

    public function testItRejectsMissingRequiredFields(): void
    {
        $postData = $this->getPostData([
            'add' => '1',
            'email' => '',
            'message' => 'short',
        ]);
        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('Could not save the report', $response['content']);
    }

    public function testItCanUpdateReportUsingPostRequest(): void
    {
        $bugReport = $this->createReportViaHttp();

        $postData = $this->getPostData([
            'update' => '1',
            'message' => 'The video on PHP OOP has audio issues, please check and fix it',
            'link' => 'https://updated.com',
            'status' => BugReport::STATUS_OPEN,
            'priority' => BugReport::PRIORITY_HIGH,
            'reportId' => $bugReport->getId(),
        ]);
        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);

        $result = $this->repository->find($bugReport->getId());
        self::assertInstanceOf(BugReport::class, $result);
        self::assertSame(
            'The video on PHP OOP has audio issues, please check and fix it',
            $result->getMessage()
        );
        self::assertSame('https://updated.com', $result->getLink());
        self::assertSame(BugReport::STATUS_OPEN, $result->getStatus());
        self::assertSame(BugReport::PRIORITY_HIGH, $result->getPriority());

        $this->cleanupReport($bugReport->getId());
    }

    public function testItCanDeleteReportUsingPostRequest(): void
    {
        $bugReport = $this->createReportViaHttp();

        $postData = [
            'csrf_token' => $this->csrfToken,
            'delete' => '1',
            'reportId' => $bugReport->getId(),
        ];
        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('Bug report deleted successfully', $response['content']);

        self::assertNull($this->repository->find($bugReport->getId()));
    }

    private function createReportViaHttp(): BugReport
    {
        $postData = $this->getPostData(['add' => '1']);
        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);
        self::assertEquals(200, $response['statusCode']);

        $result = $this->repository->findBy([
            ['email', '=', 'test@example.com'],
            ['link', '=', 'https://example.com'],
        ], 'id', 'DESC');

        $bugReport = $result[0] ?? null;
        self::assertInstanceOf(BugReport::class, $bugReport);

        $this->createdIds[] = $bugReport->getId();

        return $bugReport;
    }

    private function cleanupReport(int $reportId): void
    {
        $bugReport = $this->repository->find($reportId);
        if ($bugReport !== null) {
            $this->repository->delete($bugReport);
        }
    }

    private function cleanupCreated(): void
    {
        $queryBuilder = DbQueryBuilderFactory::make();
        $repository = new BugReportRepository($queryBuilder);

        foreach ($this->createdIds as $id) {
            $report = $repository->find($id);
            if ($report !== null) {
                $repository->delete($report);
            }
        }

        $queryBuilder->raw('DELETE FROM activities WHERE id > ' . $this->activityStartId)->affected();
    }

    private function currentMaxActivityId(): int
    {
        $rows = $this->queryBuilder->raw('SELECT MAX(id) AS max_id FROM activities')->get();
        return (int) ($rows[0]->max_id ?? 0);
    }

    private function getPostData(array $options = []): array
    {
        return array_merge([
            'csrf_token' => $this->csrfToken,
            'reportType' => 'audio',
            'message' => 'The video on xxx has audio issues, please check and fix it',
            'email' => 'test@example.com',
            'link' => 'https://example.com',
            'status' => BugReport::STATUS_NEW,
            'priority' => BugReport::PRIORITY_LOW,
        ], $options);
    }

    private function fetchCsrfToken(): string
    {
        $response = $this->client->get($this->baseUrl . '/index.php', ['cookies' => $this->cookieFile]);

        if (preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $response['content'], $matches) === 1) {
            return $matches[1];
        }

        self::fail('Unable to extract a CSRF token from the homepage');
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
