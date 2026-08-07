<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;

/** Body for creating or updating an MPK dictionary entry. */
final class MpkWriteRequest implements RequestDtoInterface
{
    public function __construct(
        public readonly string $name,
        public readonly string $description,
    ) {
        RequestValidator::nonEmptyString($this->name, 'MpkWriteRequest.name', 255);
        RequestValidator::nonEmptyString($this->description, 'MpkWriteRequest.description');
    }

    /**
     * @return array{name: string, description: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
        ];
    }
}
