<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Common;

use DevLancer\ShipX\Model\RequestDtoInterface;

/** Sender / receiver peer for request bodies (no id). */
final class PeerInput implements RequestDtoInterface
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $companyName = null,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?AddressInput $address = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'name' => $this->name,
            'company_name' => $this->companyName,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
        ];

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
