<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;

/** One parcel in a create-shipment request (template xor dimensions). */
final class ParcelInput implements RequestDtoInterface
{
    public function __construct(
        public readonly ?string $id = null,
        public readonly ?ParcelTemplate $template = null,
        public readonly ?DimensionsInput $dimensions = null,
        public readonly ?WeightInput $weight = null,
        public readonly ?bool $isNonStandard = null,
    ) {
        $hasTemplate = $this->template !== null;
        $hasDimensions = $this->dimensions !== null || $this->weight !== null;
        if ($hasTemplate === $hasDimensions) {
            throw new InvalidRequestException(
                'ParcelInput',
                'must provide either template or both dimensions and weight',
            );
        }
        if ($this->dimensions !== null && $this->weight === null) {
            throw new InvalidRequestException('ParcelInput.weight', 'required when dimensions are set');
        }
        if ($this->weight !== null && $this->dimensions === null) {
            throw new InvalidRequestException('ParcelInput.dimensions', 'required when weight is set');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'id' => $this->id,
            'template' => $this->template,
            'dimensions' => $this->dimensions,
            'weight' => $this->weight,
            'is_non_standard' => $this->isNonStandard,
        ];

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
