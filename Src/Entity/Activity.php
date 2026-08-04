<?php

declare(strict_types=1);

namespace App\Entity;

final class Activity extends Entity
{
    public const ACTION_CREATED = 'created';
    public const ACTION_UPDATED = 'updated';
    public const ACTION_DELETED = 'deleted';
    public const ACTION_BULK = 'bulk';

    public const ACTIONS = [
        self::ACTION_CREATED,
        self::ACTION_UPDATED,
        self::ACTION_DELETED,
        self::ACTION_BULK,
    ];

    private ?int $id = null;
    private string $action = self::ACTION_CREATED;
    private string $entity_type = 'bug_report';
    private ?int $entity_id = null;
    private string $message = '';
    private mixed $data = [];
    private ?string $created_at = null;

    public function getId(): int
    {
        return (int) $this->id;
    }

    public function setId(int $id): Activity
    {
        $this->id = $id;
        return $this;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function setAction(string $action): Activity
    {
        $this->action = in_array($action, self::ACTIONS, true) ? $action : self::ACTION_CREATED;
        return $this;
    }

    public function getEntityType(): string
    {
        return $this->entity_type;
    }

    public function setEntityType(string $entityType): Activity
    {
        $this->entity_type = $entityType;
        return $this;
    }

    public function getEntityId(): ?int
    {
        return $this->entity_id === null ? null : (int) $this->entity_id;
    }

    public function setEntityId(?int $entityId): Activity
    {
        $this->entity_id = $entityId;
        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): Activity
    {
        $this->message = $message;
        return $this;
    }

    public function getData(): array
    {
        if (is_string($this->data)) {
            $decoded = json_decode($this->data, true);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($this->data) ? $this->data : [];
    }

    public function setData(array $data): Activity
    {
        $this->data = $data;
        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }

    public function toArray(): array
    {
        return [
            'action' => $this->getAction(),
            'entity_type' => $this->getEntityType(),
            'entity_id' => $this->getEntityId(),
            'message' => $this->getMessage(),
            'data' => json_encode($this->getData()),
            'created_at' => $this->created_at ?: date('Y-m-d H:i:s'),
        ];
    }
}
