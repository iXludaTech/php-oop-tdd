<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\QueryBuilder;
use App\Helpers\DbQueryBuilderFactory;
use PHPUnit\Framework\TestCase;

class QueryBuilderTest extends TestCase
{
    private QueryBuilder $queryBuilder;

    protected function setUp(): void
    {
        $this->queryBuilder = DbQueryBuilderFactory::make(
            'database',
            'pdo',
            ['db_name' => 'bug_app_testing']
        );
        $this->queryBuilder->beginTransaction();
    }

    public function testItCanCreateRecords(): void
    {
        $id = $this->insertIntoTable();

        self::assertNotNull($id);
        self::assertGreaterThan(0, $id);
    }

    public function testItCanPerformRawQuery(): void
    {
        $this->insertIntoTable();
        $result = $this->queryBuilder->raw('SELECT * FROM reports;')->get();

        self::assertNotNull($result);
        self::assertNotEmpty($result);
    }

    public function testItCanPerformSelectQuery(): void
    {
        $id = $this->insertIntoTable();
        $result = $this->queryBuilder
            ->table('reports')
            ->select('*')
            ->where('id', $id)
            ->runQuery()
            ->first();

        self::assertNotNull($result);
        self::assertSame($id, (int) $result->id);
    }

    public function testItCanPerformSelectQueryWithMultipleWhereClause(): void
    {
        $id = $this->insertIntoTable();
        $result = $this->queryBuilder
            ->table('reports')
            ->select('*')
            ->where('id', $id)
            ->where('report_type', 'Report Type 1')
            ->runQuery()
            ->first();

        self::assertNotNull($result);
        self::assertSame($id, (int) $result->id);
        self::assertSame('Report Type 1', $result->report_type);
    }

    public function testItCanFindById(): void
    {
        $id = $this->insertIntoTable();
        $result = $this->queryBuilder->table('reports')
            ->select('*')
            ->find($id);

        self::assertNotNull($result);
        self::assertSame($id, (int) $result->id);
        self::assertSame('Report Type 1', $result->report_type);
    }

    public function testItCanFindOneByGivenValue(): void
    {
        $this->insertIntoTable();
        $result = $this->queryBuilder->table('reports')
            ->select('*')
            ->findOneBy('report_type', 'Report Type 1');

        self::assertNotNull($result);
        self::assertSame('Report Type 1', $result->report_type);
    }

    public function testItCanUpdateGivenRecord(): void
    {
        $id = $this->insertIntoTable();
        $count = $this->queryBuilder->table('reports')->update([
            'report_type' => 'Report Type 1 updated',
        ])->where('id', $id)->runQuery()->affected();

        self::assertEquals(1, $count);

        $result = $this->queryBuilder->select('*')->find($id);
        self::assertNotNull($result);
        self::assertSame($id, (int) $result->id);
        self::assertSame('Report Type 1 updated', $result->report_type);
    }

    public function testItCanDeleteGivenId(): void
    {
        $id = $this->insertIntoTable();
        $count = $this->queryBuilder->table('reports')->delete()
            ->where('id', $id)->runQuery()->affected();

        self::assertEquals(1, $count);

        $result = $this->queryBuilder->select('*')->find($id);
        self::assertNull($result);
    }

    public function testItCanCountRecords(): void
    {
        $this->insertIntoTable();
        $this->insertIntoTable();

        $count = $this->queryBuilder->table('reports')->countRecords();

        self::assertGreaterThanOrEqual(2, $count);
    }

    public function testItCanOrderLimitAndOffset(): void
    {
        $id = $this->insertIntoTable();
        $result = $this->queryBuilder
            ->table('reports')
            ->select('*')
            ->where('id', '>=', $id)
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->offset(0)
            ->runQuery()
            ->get();

        self::assertNotEmpty($result);
        self::assertSame($id, (int) $result[0]->id);
    }

    protected function tearDown(): void
    {
        $this->queryBuilder->rollback();
    }

    private function insertIntoTable(): int
    {
        $data = [
            'report_type' => 'Report Type 1',
            'message' => 'This is a dummy message',
            'email' => 'support@devscreencast.com',
            'link' => 'https://link.com',
            'status' => 'new',
            'priority' => 'low',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        return $this->queryBuilder->table('reports')->create($data);
    }
}
