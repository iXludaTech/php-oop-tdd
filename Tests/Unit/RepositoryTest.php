<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\QueryBuilder;
use App\Entity\BugReport;
use App\Helpers\DbQueryBuilderFactory;
use App\Repository\BugReportRepository;
use PHPUnit\Framework\TestCase;

class RepositoryTest extends TestCase
{
    private QueryBuilder $queryBuilder;
    private BugReportRepository $bugReportRepository;

    protected function setUp(): void
    {
        $this->queryBuilder = DbQueryBuilderFactory::make(
            'database',
            'pdo',
            ['db_name' => 'bug_app_testing']
        );
        $this->queryBuilder->beginTransaction();

        $this->bugReportRepository = new BugReportRepository($this->queryBuilder);
    }

    public function testItCanCreateRecordWithEntity(): void
    {
        $newBugReport = $this->createBugReport();

        self::assertInstanceOf(BugReport::class, $newBugReport);
        self::assertSame('Type 2', $newBugReport->getReportType());
        self::assertSame('https://testing-link.com', $newBugReport->getLink());
        self::assertSame('This is a dummy message', $newBugReport->getMessage());
        self::assertSame('email@test.com', $newBugReport->getEmail());
        self::assertSame(BugReport::STATUS_NEW, $newBugReport->getStatus());
        self::assertSame(BugReport::PRIORITY_LOW, $newBugReport->getPriority());
    }

    public function testItCanUpdateAGivenEntity(): void
    {
        $newBugReport = $this->createBugReport();
        $bugReport = $this->bugReportRepository->find($newBugReport->getId());
        $bugReport
            ->setMessage('this is from update method')
            ->setLink('https://newlink.com/image.png')
            ->setStatus(BugReport::STATUS_OPEN)
            ->setPriority(BugReport::PRIORITY_HIGH);
        $updatedReport = $this->bugReportRepository->update($bugReport);

        self::assertInstanceOf(BugReport::class, $updatedReport);
        self::assertSame('this is from update method', $updatedReport->getMessage());
        self::assertSame('https://newlink.com/image.png', $updatedReport->getLink());
        self::assertSame(BugReport::STATUS_OPEN, $updatedReport->getStatus());
        self::assertSame(BugReport::PRIORITY_HIGH, $updatedReport->getPriority());
    }

    public function testItCanDeleteAGivenEntity(): void
    {
        $newBugReport = $this->createBugReport();
        $this->bugReportRepository->delete($newBugReport);
        $bugReport = $this->bugReportRepository->find($newBugReport->getId());

        self::assertNull($bugReport);
    }

    public function testItCanFindByCriteria(): void
    {
        $this->createBugReport();
        $report = $this->bugReportRepository->findBy([
            ['report_type', '=', 'Type 2'],
            ['email', 'email@test.com'],
        ]);

        self::assertIsArray($report);

        $bugReport = $report[0] ?? null;
        self::assertInstanceOf(BugReport::class, $bugReport);
        self::assertSame('Type 2', $bugReport->getReportType());
        self::assertSame('email@test.com', $bugReport->getEmail());
    }

    public function testItCanSearchAndCountFilteredRecords(): void
    {
        $this->createBugReport();

        $results = $this->bugReportRepository->findFiltered(
            'testing-link',
            BugReport::STATUS_NEW,
            BugReport::PRIORITY_LOW
        );

        self::assertNotEmpty($results);

        $count = $this->bugReportRepository->countFiltered('testing-link');
        self::assertGreaterThanOrEqual(1, $count);
    }

    public function testItCanReturnStats(): void
    {
        $this->createBugReport();

        $stats = $this->bugReportRepository->stats();

        self::assertArrayHasKey('total', $stats);
        self::assertArrayHasKey('new', $stats);
        self::assertArrayHasKey('open', $stats);
        self::assertGreaterThanOrEqual(1, $stats['total']);
    }

    public function testStatsIncludeEnhancedDashboardMetrics(): void
    {
        $this->createBugReport();

        $stats = $this->bugReportRepository->stats();

        self::assertArrayHasKey('resolved', $stats);
        self::assertArrayHasKey('today', $stats);
        self::assertArrayHasKey('avg_open_days', $stats);
        self::assertArrayHasKey('oldest_open', $stats);
        self::assertIsInt($stats['today']);
        self::assertIsFloat($stats['avg_open_days']);
    }

    public function testItCanCountAllRecords(): void
    {
        $this->createBugReport();
        $count = $this->bugReportRepository->countAll();

        self::assertGreaterThanOrEqual(1, $count);
    }

    private function createBugReport(): BugReport
    {
        $bugReport = (new BugReport())
            ->setReportType('Type 2')
            ->setLink('https://testing-link.com')
            ->setMessage('This is a dummy message')
            ->setEmail('email@test.com');

        return $this->bugReportRepository->create($bugReport);
    }

    protected function tearDown(): void
    {
        $this->queryBuilder->rollback();
    }
}
