<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Entity\BugReport;
use PHPUnit\Framework\TestCase;

class BugReportTest extends TestCase
{
    public function testItHasSensibleDefaults(): void
    {
        $report = new BugReport();

        self::assertSame(BugReport::STATUS_NEW, $report->getStatus());
        self::assertSame(BugReport::PRIORITY_LOW, $report->getPriority());
        self::assertSame(0, $report->getId());
    }

    public function testItCanSetAndGetAllFields(): void
    {
        $report = (new BugReport())
            ->setReportType('audio')
            ->setEmail('dev@example.com')
            ->setMessage('Sound is broken on playback.')
            ->setLink('https://example.com/watch/42')
            ->setStatus(BugReport::STATUS_OPEN)
            ->setPriority(BugReport::PRIORITY_CRITICAL);

        self::assertSame('audio', $report->getReportType());
        self::assertSame('dev@example.com', $report->getEmail());
        self::assertSame('Sound is broken on playback.', $report->getMessage());
        self::assertSame('https://example.com/watch/42', $report->getLink());
        self::assertSame(BugReport::STATUS_OPEN, $report->getStatus());
        self::assertSame(BugReport::PRIORITY_CRITICAL, $report->getPriority());
    }

    public function testItFallsBackToDefaultOnInvalidStatusOrPriority(): void
    {
        $report = (new BugReport())
            ->setStatus('not-a-status')
            ->setPriority('not-a-priority');

        self::assertSame(BugReport::STATUS_NEW, $report->getStatus());
        self::assertSame(BugReport::PRIORITY_LOW, $report->getPriority());
    }

    public function testItNormalizesEmptyLinkToNull(): void
    {
        $report = new BugReport();
        $report->setLink('');

        self::assertNull($report->getLink());
    }

    public function testToArrayContainsAllPersistedColumns(): void
    {
        $report = (new BugReport())
            ->setReportType('ui')
            ->setEmail('a@b.com')
            ->setMessage('Button does nothing')
            ->setStatus(BugReport::STATUS_RESOLVED)
            ->setPriority(BugReport::PRIORITY_HIGH);

        $array = $report->toArray();

        self::assertArrayHasKey('id', $array);
        self::assertSame('ui', $array['report_type']);
        self::assertSame('a@b.com', $array['email']);
        self::assertSame('Button does nothing', $array['message']);
        self::assertSame(BugReport::STATUS_RESOLVED, $array['status']);
        self::assertSame(BugReport::PRIORITY_HIGH, $array['priority']);
        self::assertArrayHasKey('created_at', $array);
        self::assertArrayHasKey('updated_at', $array);
    }

    public function testLabelsAreReadable(): void
    {
        self::assertSame('Audio', BugReport::reportTypeLabel('audio'));
        self::assertSame('Resolved', BugReport::statusLabel(BugReport::STATUS_RESOLVED));
        self::assertSame('Critical', BugReport::priorityLabel(BugReport::PRIORITY_CRITICAL));
    }
}
