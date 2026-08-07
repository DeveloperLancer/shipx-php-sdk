<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;

/**
 * Body for POST /v1/organizations/{id}/batches.
 *
 * Each nested shipment is processed asynchronously; this SDK does not poll children.
 */
final class CreateBatchRequest implements RequestDtoInterface
{
    /**
     * @param array<int, BatchShipmentInput> $shipments
     */
    public function __construct(
        public readonly array $shipments,
        public readonly ?bool $onlyChoiceOfOffer = null,
    ) {
        RequestValidator::nonEmptyList($this->shipments, 'CreateBatchRequest.shipments');
        RequestValidator::itemLimit($this->shipments, 1000, 'CreateBatchRequest.shipments');
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'shipments' => $this->shipments,
            'only_choice_of_offer' => $this->onlyChoiceOfOffer,
        ];

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
