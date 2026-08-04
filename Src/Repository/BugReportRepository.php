<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BugReport;

class BugReportRepository extends Repository
{
    protected static string $table = 'reports';
    protected static string $className = BugReport::class;

    /**
     * Find reports matching an optional search term, status and priority.
     */
    public function findFiltered(
        string $search = '',
        ?string $status = null,
        ?string $priority = null,
        string $orderBy = 'created_at',
        string $direction = 'DESC',
        int $limit = 0,
        int $offset = 0
    ): array {
        $queryBuilder = $this->queryBuilder->table(static::$table)->select();
        foreach ($this->criteriaFor($search, $status, $priority) as $criterion) {
            $queryBuilder->where(...$criterion);
        }
        if ($limit > 0) {
            $queryBuilder->limit($limit)->offset($offset);
        }
        return $queryBuilder->orderBy($orderBy, $direction)->runQuery()->fetchInto(static::$className);
    }

    /**
     * Count reports matching an optional search term, status and priority.
     */
    public function countFiltered(
        string $search = '',
        ?string $status = null,
        ?string $priority = null
    ): int {
        $queryBuilder = $this->queryBuilder->table(static::$table);
        foreach ($this->criteriaFor($search, $status, $priority) as $criterion) {
            $queryBuilder->where(...$criterion);
        }
        return $queryBuilder->countRecords();
    }

    /**
     * Aggregated stats used by the dashboard header cards.
     */
    public function stats(): array
    {
        $stats = [
            'total' => 0,
            'new' => 0,
            'open' => 0,
            'resolved' => 0,
            'closed' => 0,
            'low_priority' => 0,
            'medium_priority' => 0,
            'high_priority' => 0,
            'critical_priority' => 0,
            'today' => 0,
            'avg_open_days' => 0.0,
            'oldest_open' => null,
        ];

        $rows = $this->queryBuilder->raw(
            'SELECT status, COUNT(*) AS total FROM `reports` GROUP BY status'
        )->get();

        foreach ($rows as $row) {
            if (isset($stats[$row->status])) {
                $stats[$row->status] = (int) $row->total;
            }
            $stats['total'] += (int) $row->total;
        }

        $rows = $this->queryBuilder->raw(
            'SELECT priority, COUNT(*) AS total FROM `reports` GROUP BY priority'
        )->get();

        foreach ($rows as $row) {
            $key = $row->priority . '_priority';
            if (isset($stats[$key])) {
                $stats[$key] = (int) $row->total;
            }
        }

        $today = $this->queryBuilder->raw(
            'SELECT COUNT(*) AS total FROM `reports` WHERE DATE(created_at) = CURDATE()'
        )->get();
        $stats['today'] = (int) ($today[0]->total ?? 0);

        $age = $this->queryBuilder->raw(
            "SELECT ROUND(AVG(DATEDIFF(NOW(), created_at)), 1) AS days
             FROM `reports` WHERE status IN ('new','open')"
        )->get();
        $stats['avg_open_days'] = (float) ($age[0]->days ?? 0);

        $oldest = $this->queryBuilder->raw(
            "SELECT MIN(created_at) AS created_at
             FROM `reports` WHERE status IN ('new','open')"
        )->get();
        $stats['oldest_open'] = $oldest[0]->created_at ?? null;

        return $stats;
    }

    private function criteriaFor(string $search, ?string $status, ?string $priority): array
    {
        $criteria = [];

        if ($search !== '') {
            $criteria[] = [
                "CONCAT(report_type, ' ', email, ' ', message, ' ', link)",
                'LIKE',
                '%' . $search . '%',
            ];
        }

        if ($status !== null && $status !== '') {
            $criteria[] = ['status', '=', $status];
        }

        if ($priority !== null && $priority !== '') {
            $criteria[] = ['priority', '=', $priority];
        }

        return $criteria;
    }
}
