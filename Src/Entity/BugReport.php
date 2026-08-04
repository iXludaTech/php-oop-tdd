<?php

declare(strict_types=1);

namespace App\Entity;

class BugReport extends Entity
{
    public const REPORT_TYPES = ['ui', 'audio', 'video', 'performance', 'login', 'security', 'payment', 'other'];

    public const REPORT_TYPE_LABELS = [
        'ui' => 'UI / UX',
        'audio' => 'Audio',
        'video' => 'Video',
        'performance' => 'Performance',
        'login' => 'Login / Auth',
        'security' => 'Security',
        'payment' => 'Payment',
        'other' => 'Other',
    ];

    public const STATUS_NEW = 'new';
    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_OPEN,
        self::STATUS_RESOLVED,
        self::STATUS_CLOSED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_NEW => 'New',
        self::STATUS_OPEN => 'Open',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_CLOSED => 'Closed',
    ];

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_CRITICAL = 'critical';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_MEDIUM,
        self::PRIORITY_HIGH,
        self::PRIORITY_CRITICAL,
    ];

    public const PRIORITY_LABELS = [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_MEDIUM => 'Medium',
        self::PRIORITY_HIGH => 'High',
        self::PRIORITY_CRITICAL => 'Critical',
    ];

    private ?int $id = null;
    private ?string $report_type = null;
    private ?string $email = null;
    private ?string $link = null;
    private ?string $message = null;
    private string $status = self::STATUS_NEW;
    private string $priority = self::PRIORITY_LOW;
    private ?string $created_at = null;
    private ?string $updated_at = null;

    public function getId(): int
    {
        return (int) $this->id;
    }

    public function setId(int $id): BugReport
    {
        $this->id = $id;
        return $this;
    }

    public function setReportType(string $reportType): BugReport
    {
        $this->report_type = $reportType;
        return $this;
    }

    public function getReportType(): string
    {
        return (string) $this->report_type;
    }

    public function getEmail(): string
    {
        return (string) $this->email;
    }

    public function setEmail(string $email): BugReport
    {
        $this->email = $email;
        return $this;
    }

    public function getLink(): ?string
    {
        return $this->link;
    }

    public function setLink(?string $link): BugReport
    {
        $this->link = $link !== '' ? $link : null;
        return $this;
    }

    public function getMessage(): string
    {
        return (string) $this->message;
    }

    public function setMessage(string $message): BugReport
    {
        $this->message = $message;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): BugReport
    {
        $this->status = in_array($status, self::STATUSES, true) ? $status : self::STATUS_NEW;
        return $this;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function setPriority(string $priority): BugReport
    {
        $this->priority = in_array($priority, self::PRIORITIES, true) ? $priority : self::PRIORITY_LOW;
        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updated_at;
    }

    public static function reportTypeLabel(string $type): string
    {
        return self::REPORT_TYPE_LABELS[$type] ?? ucfirst($type);
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    public static function priorityLabel(string $priority): string
    {
        return self::PRIORITY_LABELS[$priority] ?? ucfirst($priority);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'report_type' => $this->getReportType(),
            'email' => $this->getEmail(),
            'message' => $this->getMessage(),
            'link' => $this->getLink(),
            'status' => $this->getStatus(),
            'priority' => $this->getPriority(),
            'created_at' => $this->created_at ?: date('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at ?: date('Y-m-d H:i:s'),
        ];
    }
}
