<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\QueryBuilder;
use App\Entity\Activity;
use App\Helpers\DbQueryBuilderFactory;
use App\Repository\ActivityRepository;
use PHPUnit\Framework\TestCase;

class ActivityRepositoryTest extends TestCase
{
    private QueryBuilder $queryBuilder;
    private ActivityRepository $activities;

    protected function setUp(): void
    {
        $this->queryBuilder = DbQueryBuilderFactory::make(
            'database',
            'pdo',
            ['db_name' => 'bug_app_testing']
        );
        $this->queryBuilder->beginTransaction();

        $this->activities = new ActivityRepository($this->queryBuilder);
    }

    protected function tearDown(): void
    {
        $this->queryBuilder->rollback();
    }

    public function testItCanLogAndFetchRecentActivities(): void
    {
        $activity = $this->activities->log(Activity::ACTION_CREATED, 5, 'New video report from a@b.com.');

        self::assertInstanceOf(Activity::class, $activity);
        self::assertSame(Activity::ACTION_CREATED, $activity->getAction());
        self::assertSame(5, $activity->getEntityId());
        self::assertSame('bug_report', $activity->getEntityType());

        $recent = $this->activities->recent(10);
        self::assertNotEmpty($recent);
        self::assertSame($activity->getId(), $recent[0]->getId());
    }

    public function testItPersistsTheDataPayloadAsJson(): void
    {
        $this->activities->log(Activity::ACTION_BULK, null, 'Bulk deleted 2 reports.', ['ids' => [1, 2]]);

        $recent = $this->activities->recent(1);
        $latest = $recent[0];

        self::assertSame(Activity::ACTION_BULK, $latest->getAction());
        self::assertSame([1, 2], $latest->getData()['ids']);
        self::assertNull($latest->getEntityId());
    }

    public function testItCanFilterByAction(): void
    {
        $this->activities->log(Activity::ACTION_CREATED, 1, 'created one');
        $this->activities->log(Activity::ACTION_DELETED, 2, 'deleted one');

        $deleted = $this->activities->findByAction(Activity::ACTION_DELETED);

        self::assertNotEmpty($deleted);
        foreach ($deleted as $activity) {
            self::assertSame(Activity::ACTION_DELETED, $activity->getAction());
        }
    }

    public function testRecentRespectsTheLimit(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->activities->log(Activity::ACTION_CREATED, $i, "message {$i}");
        }

        self::assertCount(3, $this->activities->recent(3));
    }
}
