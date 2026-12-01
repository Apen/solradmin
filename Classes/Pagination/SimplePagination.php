<?php

declare(strict_types=1);

namespace Sng\Solradmin\Pagination;

class SimplePagination
{
    protected int $numberOfPages = 0;

    protected int $maximumNumberOfLinks = 99;

    protected int $displayRangeStart = 1;

    protected int $displayRangeEnd = 1;

    /**
     * @var list<array{number: int, isCurrent: bool}>
     */
    protected array $pages = [];

    public function __construct(
        protected int $nbItems,
        protected int $currentPage,
        int $itemsPerPage
    ) {
        $this->numberOfPages = max(1, (int) ceil($this->nbItems / $itemsPerPage));
    }

    public function getPreviousPageNumber(): ?int
    {
        $previousPage = $this->currentPage - 1;

        if ($previousPage > $this->numberOfPages) {
            return null;
        }

        return $previousPage >= $this->getFirstPageNumber()
            ? $previousPage
            : null;
    }

    public function getNextPageNumber(): ?int
    {
        $nextPage = $this->currentPage + 1;

        return $nextPage <= $this->numberOfPages
            ? $nextPage
            : null;
    }

    public function generate(): void
    {
        $this->calculateDisplayRange();
        $pages = [];
        for ($i = $this->displayRangeStart; $i <= $this->displayRangeEnd; ++$i) {
            $pages[] = [
                'number' => $i,
                'isCurrent' => $i === $this->currentPage,
            ];
        }

        $this->pages = $pages;
    }

    public function getFirstPageNumber(): int
    {
        return 1;
    }

    public function getLastPageNumber(): int
    {
        return $this->numberOfPages;
    }

    /**
     * If a certain number of links should be displayed, adjust before and after
     * amounts accordingly.
     */
    protected function calculateDisplayRange(): void
    {
        $maximumNumberOfLinks = $this->maximumNumberOfLinks;
        if ($maximumNumberOfLinks > $this->numberOfPages) {
            $maximumNumberOfLinks = $this->numberOfPages;
        }

        $delta = intdiv($maximumNumberOfLinks, 2);
        $this->displayRangeStart = $this->currentPage - $delta;
        $this->displayRangeEnd = $this->currentPage + $delta - ($maximumNumberOfLinks % 2 === 0 ? 1 : 0);
        if ($this->displayRangeStart < 1) {
            $this->displayRangeEnd -= $this->displayRangeStart - 1;
        }

        if ($this->displayRangeEnd > $this->numberOfPages) {
            $this->displayRangeStart -= $this->displayRangeEnd - $this->numberOfPages;
        }

        $this->displayRangeStart = max($this->displayRangeStart, 1);
        $this->displayRangeEnd = min($this->displayRangeEnd, $this->numberOfPages);
    }

    public function setMaximumNumberOfLinks(int $maximumNumberOfLinks): void
    {
        $this->maximumNumberOfLinks = $maximumNumberOfLinks;
    }

    /**
     * @return list<array{number: int, isCurrent: bool}>
     */
    public function getPages(): array
    {
        return $this->pages;
    }

    public function getHasLessPages(): bool
    {
        return $this->displayRangeStart > 2;
    }

    public function getHasMorePages(): bool
    {
        return $this->displayRangeEnd + 1 < $this->numberOfPages;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }
}
