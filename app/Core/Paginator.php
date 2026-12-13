<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Offset paginator. Cursor pagination is available for high-volume listings
 * through repositories when needed.
 */
class Paginator
{
    public function __construct(
        public readonly int $total,
        public int $perPage,
        public int $currentPage,
        private readonly string $path = '',
        private readonly array $query = []
    ) {
        $this->perPage = max(1, $perPage);
        $this->currentPage = max(1, $currentPage);
    }

    public static function fromRequest(Request $request, int $total, int $perPage = 20): self
    {
        $page = max(1, (int) $request->query('page', 1));

        return new self($total, $perPage, $page, $request->path(), $request->query());
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function offset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    public function hasPages(): bool
    {
        return $this->lastPage() > 1;
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->offset() + $this->perPage);
    }

    public function previousPage(): ?int
    {
        return $this->currentPage > 1 ? $this->currentPage - 1 : null;
    }

    public function nextPage(): ?int
    {
        return $this->currentPage < $this->lastPage() ? $this->currentPage + 1 : null;
    }

    public function url(int $page): string
    {
        $query = $this->query;
        unset($query['page']);

        if ($page > 1) {
            $query['page'] = $page;
        }

        $base = $this->path !== '' ? $this->path : '/';

        return $base . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    }

    /** @return array<int, int|null> */
    public function window(int $radius = 2): array
    {
        $pages = [];
        $last = $this->lastPage();

        for ($page = 1; $page <= $last; $page++) {
            if ($page === 1 || $page === $last || abs($page - $this->currentPage) <= $radius) {
                $pages[] = $page;
            } elseif (end($pages) !== null) {
                $pages[] = null;
            }
        }

        return $pages;
    }
}
