<?php

declare(strict_types=1);

namespace App\Http;

class Paginator
{
    private int $lastPage;

    /**
     * @param int    $total       Total number of matching records.
     * @param int    $perPage     Number of records per page.
     * @param int    $currentPage Current (1-based) page number.
     * @param string $query       Additional query string (without the page param).
     */
    public function __construct(
        private int $total,
        private int $perPage,
        private int $currentPage,
        private string $query = ''
    ) {
        $this->perPage = max(1, $perPage);
        $this->lastPage = max(1, (int) ceil($this->total / $this->perPage));
        $this->currentPage = max(1, min($this->lastPage, $currentPage));
    }

    public function total(): int
    {
        return $this->total;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function currentPage(): int
    {
        return $this->currentPage;
    }

    public function lastPage(): int
    {
        return $this->lastPage;
    }

    public function offset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    public function hasPages(): bool
    {
        return $this->lastPage > 1;
    }

    public function hasPrevious(): bool
    {
        return $this->currentPage > 1;
    }

    public function hasNext(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    public function previousPage(): int
    {
        return max(1, $this->currentPage - 1);
    }

    public function nextPage(): int
    {
        return min($this->lastPage, $this->currentPage + 1);
    }

    public function firstItem(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function lastItem(): int
    {
        return min($this->total, $this->offset() + $this->perPage);
    }

    /**
     * URL for a given page, preserving the current filter query string.
     */
    public function url(int $page): string
    {
        $url = 'index.php?page=' . $page;
        if ($this->query !== '') {
            $url .= '&' . $this->query;
        }
        return $url;
    }

    /**
     * Page numbers with "..." placeholders for large pagination bars.
     *
     * @return array<int|string>
     */
    public function pageLinks(): array
    {
        if (!$this->hasPages()) {
            return [1];
        }

        $last = $this->lastPage;
        $current = $this->currentPage;
        $links = [1];

        if ($current > 3) {
            $links[] = '...';
        }

        for ($i = max(2, $current - 1); $i <= min($last - 1, $current + 1); $i++) {
            $links[] = $i;
        }

        if ($current < $last - 2) {
            $links[] = '...';
        }

        if ($last > 1) {
            $links[] = $last;
        }

        return $links;
    }
}
