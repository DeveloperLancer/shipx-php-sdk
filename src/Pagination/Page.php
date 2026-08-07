<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Pagination;

use DevLancer\ShipX\Validation\RequestValidator;

/** Request-side page / per_page query parameters. */
final class Page
{
    public function __construct(
        public readonly int $page = 1,
        public readonly int $perPage = 20,
    ) {
        RequestValidator::integerMin($this->page, 1, 'Page.page');
        RequestValidator::integerMin($this->perPage, 1, 'Page.perPage');
    }

    /**
     * @return array{page: int, per_page: int}
     */
    public function toQuery(): array
    {
        return [
            'page' => $this->page,
            'per_page' => $this->perPage,
        ];
    }
}
