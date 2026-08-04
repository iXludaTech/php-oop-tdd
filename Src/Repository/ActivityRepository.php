<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Activity;

class ActivityRepository extends Repository
{
    protected static string $table = 'activities';
    protected static string $className = Activity::class;

    /**
     * Record a single activity entry in the audit log.
     */
    public function log(
        string $action,
        ?int $entityId,
        string $message,
        array $data = [],
        string $entityType = 'bug_report'
    ): Activity {
        $activity = (new Activity())
            ->setAction($action)
            ->setEntityType($entityType)
            ->setEntityId($entityId)
            ->setMessage($message)
            ->setData($data);

        return $this->create($activity);
    }

    /**
     * The most recent activity entries, newest first.
     */
    public function recent(int $limit = 8): array
    {
        return $this->queryBuilder
            ->table(static::$table)
            ->select()
            ->orderBy('id', 'DESC')
            ->limit(max(1, $limit))
            ->runQuery()
            ->fetchInto(static::$className);
    }

    /**
     * Activity entries filtered by action.
     */
    public function findByAction(string $action, int $limit = 20): array
    {
        return $this->queryBuilder
            ->table(static::$table)
            ->select()
            ->where('action', $action)
            ->orderBy('id', 'DESC')
            ->limit(max(1, $limit))
            ->runQuery()
            ->fetchInto(static::$className);
    }
}
