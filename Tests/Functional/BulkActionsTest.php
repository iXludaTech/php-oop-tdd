<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Entity\BugReport;
use App\Helpers\DbQueryBuilderFactory;
use App\Helpers\HttpClient;
use App\Repository\BugReportRepository;
use PHPUnit\Framework\TestCase;

class BulkActionsTest extends TestCase
{
    private string $baseUrl;
    private HttpClient $client;
    private string $cookieFile;
    private string $csrfToken;
    private BugReportRepository $repository;
    private array $createdIds = [];
    private int $activityStartId = 0;

    protected function setUp(): void
    {
        $this->baseUrl = getenv('TEST_BASE_URL') ?: 'http://127.0.0.1:8000';
        $this->client = new HttpClient();

        $check = $this->client->get($this->baseUrl . '/health.php');
        if ((int) $check['statusCode'] !== 200) {
            self::markTestSkipped('Web server not running.');
        }

        $this->cookieFile = tempnam(sys_get_temp_dir(), 'cookie');
        $this->csrfToken = $this->getCsrfToken();
        $this->repository = new BugReportRepository(DbQueryBuilderFactory::make());

        $rows = DbQueryBuilderFactory::make()
            ->raw('SELECT MAX(id) AS max_id FROM activities')
            ->get();
        $this->activityStartId = (int) ($rows[0]->max_id ?? 0);
    }

    protected function tearDown(): void
    {
        if (is_file($this->cookieFile)) {
            unlink($this->cookieFile);
        }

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

    public function testItCanBulkDeleteSelectedReports(): void
    {
        $first = $this->createReportViaHttp('bulk-delete-a@example.com');
        $second = $this->createReportViaHttp('bulk-delete-b@example.com');

        $postData = [
            'csrf_token' => $this->csrfToken,
            'bulk' => 'delete',
            'selected' => [$first->getId(), $second->getId()],
        ];

        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('2 report(s) deleted successfully', $response['content']);
        self::assertNull($this->repository->find($first->getId()));
        self::assertNull($this->repository->find($second->getId()));
    }

    public function testItCanBulkUpdateTheStatus(): void
    {
        $report = $this->createReportViaHttp('bulk-update@example.com');

        $postData = [
            'csrf_token' => $this->csrfToken,
            'bulk' => 'update',
            'bulkStatus' => BugReport::STATUS_RESOLVED,
            'selected' => [$report->getId()],
        ];

        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('updated to Resolved', $response['content']);

        $updated = $this->repository->find($report->getId());
        self::assertSame(BugReport::STATUS_RESOLVED, $updated->getStatus());

        $this->repository->delete($updated);
    }

    public function testBulkActionWithoutSelectionWarns(): void
    {
        $postData = [
            'csrf_token' => $this->csrfToken,
            'bulk' => 'delete',
            'selected' => [],
        ];

        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('No reports were selected', $response['content']);
    }

    private function createReportViaHttp(string $email): BugReport
    {
        $postData = [
            'csrf_token' => $this->csrfToken,
            'add' => '1',
            'reportType' => 'video',
            'email' => $email,
            'message' => 'Bulk actions functional test report.',
            'link' => '',
            'status' => BugReport::STATUS_NEW,
            'priority' => 'medium',
        ];

        $response = $this->client->post($this->baseUrl . '/index.php', $postData, ['cookies' => $this->cookieFile]);

        self::assertEquals(200, $response['statusCode']);
        self::assertStringContainsString('Bug report created successfully', $response['content']);

        return $this->findLatestReport($email);
    }

    private function findLatestReport(string $email): BugReport
    {
        $reports = $this->repository->findAll();
        $latest = null;

        foreach ($reports as $report) {
            if ($report->getEmail() === $email) {
                $latest = $report;
            }
        }

        self::assertNotNull($latest, "Report with email {$email} was not found.");

        $this->createdIds[] = $latest->getId();

        return $latest;
    }

    private function getCsrfToken(): string
    {
        $response = $this->client->get($this->baseUrl . '/index.php', ['cookies' => $this->cookieFile]);

        if (preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $response['content'], $matches) === 1) {
            return $matches[1];
        }

        self::fail('Unable to extract a CSRF token from the homepage');
    }
}
