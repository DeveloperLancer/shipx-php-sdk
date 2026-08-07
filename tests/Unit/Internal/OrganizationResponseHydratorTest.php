<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Internal;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Internal\OrganizationResponseHydrator;
use JsonException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OrganizationResponseHydratorTest extends TestCase
{
    public function testHydratesOrganizationFromFixture(): void
    {
        $organization = OrganizationResponseHydrator::organization(self::loadObject('get.json'));

        self::assertSame(1, $organization->id->value);
        self::assertSame('ShipX', $organization->name);
        self::assertSame(['inpost_locker', 'inpost_courier'], $organization->carriers);
        self::assertSame(['inpost_locker_standard', 'inpost_courier_standard'], $organization->services);
        self::assertNull($organization->invoiceAddress);
        self::assertNotNull($organization->contactPerson);
        self::assertNull($organization->contactPerson->email);
        self::assertNotNull($organization->address);
        self::assertSame('Kraków', $organization->address->city);
        self::assertNotNull($organization->createdAt);
        self::assertSame('+01:00', $organization->createdAt->getTimezone()->getName());
    }

    public function testHydratesListFromFixture(): void
    {
        $page = OrganizationResponseHydrator::organizationList(self::loadObject('list.json'));

        self::assertCount(1, $page->items);
        self::assertSame(1, $page->count);
        self::assertSame(1, $page->page);
        self::assertSame(20, $page->perPage);
        self::assertSame('ShipX', $page->items[0]->name);
    }

    public function testHydratesStatisticsFromFixture(): void
    {
        $stats = OrganizationResponseHydrator::statistics(self::loadObject('statistics.json'));

        self::assertSame(23, $stats->toSend);
        self::assertSame(31, $stats->inLogistics);
        self::assertSame(58, $stats->delivered);
    }

    public function testMissingServicesDefaultsToEmptyList(): void
    {
        $organization = OrganizationResponseHydrator::organization([
            'id' => 2,
            'name' => 'Bare',
        ]);

        self::assertSame([], $organization->services);
        self::assertSame([], $organization->carriers);
    }

    public function testMissingNameThrows(): void
    {
        $this->expectException(ResponseMappingException::class);
        OrganizationResponseHydrator::organization(['id' => 1]);
    }

    public function testMissingIdThrows(): void
    {
        $this->expectException(ResponseMappingException::class);
        OrganizationResponseHydrator::organization(['name' => 'ShipX']);
    }

    /** @return array<string, mixed> */
    private static function loadObject(string $file): array
    {
        $path = dirname(__DIR__, 2) . '/Fixture/Organization/' . $file;
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $path);
        }

        try {
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Invalid JSON in ' . $path, 0, $exception);
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new RuntimeException('Expected JSON object in ' . $path);
        }

        $result = [];
        foreach ($decoded as $key => $value) {
            if (!is_string($key)) {
                throw new RuntimeException('Expected string keys in ' . $path);
            }
            $result[$key] = $value;
        }

        return $result;
    }
}
