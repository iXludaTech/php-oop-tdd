<?php

declare(strict_types=1);

namespace App\Database;

use InvalidArgumentException;

trait Query
{
    public function getQuery(string $type)
    {
        switch ($type) {
            case self::DML_TYPE_SELECT:
                $fields = $this->fields ?: self::COLUMNS;
                $query = sprintf('SELECT %s FROM `%s`', $fields, $this->table);
                if ($this->placeholders) {
                    $query .= ' WHERE ' . implode(' AND ', $this->placeholders);
                }
                if ($this->orderBy) {
                    $query .= ' ORDER BY ' . implode(', ', $this->orderBy);
                }
                if ($this->limit) {
                    $query .= ' LIMIT ' . (int) $this->limit;
                    if ($this->offset) {
                        $query .= ' OFFSET ' . (int) $this->offset;
                    }
                }
                return $query;
            case self::DML_TYPE_INSERT:
                return sprintf(
                    'INSERT INTO `%s` (%s) VALUES (%s)',
                    $this->table,
                    $this->fields,
                    implode(',', $this->placeholders)
                );
            case self::DML_TYPE_UPDATE:
                return sprintf(
                    'UPDATE `%s` SET %s WHERE %s',
                    $this->table,
                    implode(', ', $this->fields),
                    implode(' AND ', $this->placeholders)
                );
            case self::DML_TYPE_DELETE:
                return sprintf(
                    'DELETE FROM `%s` WHERE %s',
                    $this->table,
                    implode(' AND ', $this->placeholders)
                );
            default:
                throw new InvalidArgumentException('Dml type not supported');
        }
    }
}
