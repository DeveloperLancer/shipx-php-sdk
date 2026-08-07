<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Pagination\Page;

/** Query options for GET /v1/organizations/{id}/mpks. */
final class MpkListOptions
{
    private const SORT_ORDER = ['asc', 'desc'];

    public function __construct(
        public readonly ?Page $page = null,
        public readonly ?string $sortBy = null,
        public readonly ?string $sortOrder = null,
    ) {
        if ($this->sortOrder !== null && !in_array($this->sortOrder, self::SORT_ORDER, true)) {
            throw new InvalidRequestException('MpkListOptions.sortOrder', 'must be one of: asc, desc');
        }
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toQuery(): array
    {
        $query = $this->page?->toQuery() ?? [];
        $query['sort_by'] = $this->sortBy;
        $query['sort_order'] = $this->sortOrder;

        return $query;
    }
}
