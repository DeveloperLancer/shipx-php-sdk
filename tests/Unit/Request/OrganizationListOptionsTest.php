<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\OrganizationListOptions;
use PHPUnit\Framework\TestCase;

final class OrganizationListOptionsTest extends TestCase
{
    public function testAcceptsKnownLanguage(): void
    {
        $options = new OrganizationListOptions(new Page(2, 10), 'pl_PL');

        self::assertSame(2, $options->page?->page);
        self::assertSame('pl_PL', $options->acceptLanguage);
    }

    public function testRejectsUnknownLanguage(): void
    {
        $this->expectException(InvalidRequestException::class);
        new OrganizationListOptions(acceptLanguage: 'de_DE');
    }
}
