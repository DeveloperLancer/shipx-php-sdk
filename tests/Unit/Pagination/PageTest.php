<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Pagination;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Pagination\PageResult;
use PHPUnit\Framework\TestCase;

final class PageTest extends TestCase
{
    public function testToQuery(): void
    {
        self::assertSame(
            ['page' => 2, 'per_page' => 50],
            (new Page(2, 50))->toQuery(),
        );
    }

    public function testRejectsInvalidPage(): void
    {
        $this->expectException(InvalidRequestException::class);
        new Page(0, 10);
    }

    public function testPageResultKeepsListItems(): void
    {
        $result = new PageResult(['a', 'b'], count: 2, page: 1, perPage: 20, href: null, totalPages: 1);

        self::assertSame(['a', 'b'], $result->items);
        self::assertSame(2, $result->count);
        self::assertSame(1, $result->totalPages);
    }
}
