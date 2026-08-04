<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Paginator;
use PHPUnit\Framework\TestCase;

class PaginatorTest extends TestCase
{
    public function testItComputesLastPage(): void
    {
        $paginator = new Paginator(25, 10, 1);

        self::assertSame(3, $paginator->lastPage());
        self::assertSame(25, $paginator->total());
        self::assertSame(10, $paginator->perPage());
    }

    public function testItClampsCurrentPageToValidRange(): void
    {
        $paginator = new Paginator(25, 10, 99);
        self::assertSame(3, $paginator->currentPage());

        $paginator = new Paginator(0, 10, 1);
        self::assertSame(1, $paginator->currentPage());
        self::assertSame(1, $paginator->lastPage());
    }

    public function testItComputesOffset(): void
    {
        $paginator = new Paginator(100, 10, 3);
        self::assertSame(20, $paginator->offset());
    }

    public function testItExposesNavigationState(): void
    {
        $paginator = new Paginator(100, 10, 3);

        self::assertTrue($paginator->hasPages());
        self::assertTrue($paginator->hasPrevious());
        self::assertTrue($paginator->hasNext());
        self::assertSame(2, $paginator->previousPage());
        self::assertSame(4, $paginator->nextPage());
    }

    public function testItBuildsUrlsPreservingQueryString(): void
    {
        $paginator = new Paginator(100, 10, 2, 'search=video&status=open');

        self::assertSame('index.php?page=3&search=video&status=open', $paginator->url(3));
    }

    public function testItBuildsPageLinksWithEllipsis(): void
    {
        $paginator = new Paginator(200, 10, 5);

        self::assertSame([1, '...', 4, 5, 6, '...', 20], $paginator->pageLinks());
    }

    public function testFirstAndLastItem(): void
    {
        $paginator = new Paginator(27, 10, 3);

        self::assertSame(21, $paginator->firstItem());
        self::assertSame(27, $paginator->lastItem());
    }
}
