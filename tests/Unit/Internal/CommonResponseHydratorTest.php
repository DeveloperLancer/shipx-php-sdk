<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Internal;

use DevLancer\ShipX\Internal\CommonResponseHydrator;
use JsonException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CommonResponseHydratorTest extends TestCase
{
    public function testHydratesAddressFromFixture(): void
    {
        $address = CommonResponseHydrator::address(self::loadObject('address.json'));

        self::assertNotNull($address);
        self::assertSame(10, $address->id);
        self::assertSame('Malborska', $address->street);
        self::assertSame('130', $address->buildingNumber);
        self::assertSame('31-209', $address->postCode);
        self::assertSame('PL', $address->countryCode);
    }

    public function testHydratesPeerFromFixture(): void
    {
        $peer = CommonResponseHydrator::peer(self::loadObject('peer.json'));

        self::assertNotNull($peer);
        self::assertSame('Jan', $peer->firstName);
        self::assertNotNull($peer->address);
        self::assertSame('Kraków', $peer->address->city);
    }

    public function testHydratesMoneyFromFixture(): void
    {
        $money = CommonResponseHydrator::money(self::loadObject('money.json'));

        self::assertSame('12.50', $money->amount);
        self::assertSame('PLN', $money->currency);
    }

    public function testHydratesPageMetaFromFixture(): void
    {
        $meta = CommonResponseHydrator::pageMeta(self::loadObject('paginated_meta.json'));

        self::assertSame(2, $meta['count']);
        self::assertSame(1, $meta['page']);
        self::assertSame(20, $meta['per_page']);
        self::assertNull($meta['total_pages']);
        self::assertNotNull($meta['href']);
    }

    public function testCountryCodeHelper(): void
    {
        $code = CommonResponseHydrator::countryCode('pl');

        self::assertTrue($code->isKnown());
        self::assertSame('PL', $code->value);
    }

    /** @return array<string, mixed> */
    private static function loadObject(string $file): array
    {
        $path = dirname(__DIR__, 2) . '/Fixture/Common/' . $file;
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
