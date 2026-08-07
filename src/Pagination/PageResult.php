<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Pagination;

/**
 * @template T
 */
final class PageResult
{
    /** @var list<T> */
    public readonly array $items;

    /**
     * @param array<int, T> $items
     */
    public function __construct(
        array $items,
        public readonly int $count,
        public readonly int $page,
        public readonly int $perPage,
        public readonly ?string $href = null,
        public readonly ?int $totalPages = null,
    ) {
        if (!array_is_list($items)) {
            throw new \InvalidArgumentException('PageResult items must be a list.');
        }
        $this->items = $items;
    }
}
