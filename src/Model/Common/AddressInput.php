<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Common;

use DevLancer\ShipX\Model\RequestDtoInterface;

/** Postal address for request bodies (no id). */
final class AddressInput implements RequestDtoInterface
{
    public function __construct(
        public readonly ?string $street = null,
        public readonly ?string $buildingNumber = null,
        public readonly ?string $line1 = null,
        public readonly ?string $line2 = null,
        public readonly ?string $city = null,
        public readonly ?string $postCode = null,
        public readonly ?string $countryCode = null,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'street' => $this->street,
            'building_number' => $this->buildingNumber,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'post_code' => $this->postCode,
            'country_code' => $this->countryCode,
        ];

        return array_filter(
            $payload,
            static fn (?string $value): bool => $value !== null,
        );
    }
}
