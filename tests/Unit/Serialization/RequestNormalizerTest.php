<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Serialization;

use DevLancer\ShipX\Model\Common\AddressInput;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Serialization\RequestNormalizer;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\OrganizationId;
use PHPUnit\Framework\TestCase;

final class RequestNormalizerTest extends TestCase
{
    public function testNormalizesArrayPassthrough(): void
    {
        $normalizer = new RequestNormalizer();

        self::assertSame(['a' => 1], $normalizer->normalize(['a' => 1]));
    }

    public function testNormalizesDto(): void
    {
        $dto = new class implements RequestDtoInterface {
            /** @return array{service: string} */
            public function jsonSerialize(): array
            {
                return ['service' => 'inpost_locker_standard'];
            }
        };

        self::assertSame(
            ['service' => 'inpost_locker_standard'],
            (new RequestNormalizer())->normalize($dto),
        );
    }

    public function testNormalizesNestedPeerMoneyAndId(): void
    {
        $dto = new class (
            new PeerInput(
                firstName: 'Jan',
                lastName: 'Kowalski',
                phone: '500600700',
                address: new AddressInput(
                    street: 'Malborska',
                    buildingNumber: '130',
                    city: 'Kraków',
                    postCode: '31-209',
                    countryCode: 'PL',
                ),
            ),
            Money::fromDecimalString('12.50'),
            OrganizationId::fromInt(7),
        ) implements RequestDtoInterface {
            public function __construct(
                private readonly PeerInput $receiver,
                private readonly Money $cod,
                private readonly OrganizationId $organizationId,
            ) {
            }

            /** @return array<string, mixed> */
            public function jsonSerialize(): array
            {
                return [
                    'organization_id' => $this->organizationId,
                    'receiver' => $this->receiver,
                    'cod' => $this->cod,
                ];
            }
        };

        $normalized = (new RequestNormalizer())->normalize($dto);

        self::assertSame('7', $normalized['organization_id']);
        self::assertIsArray($normalized['cod']);
        self::assertSame(12.5, $normalized['cod']['amount']);
        self::assertSame('PLN', $normalized['cod']['currency']);
        self::assertIsArray($normalized['receiver']);
        self::assertSame('Jan', $normalized['receiver']['first_name']);
        self::assertIsArray($normalized['receiver']['address']);
        self::assertSame('130', $normalized['receiver']['address']['building_number']);
    }
}
