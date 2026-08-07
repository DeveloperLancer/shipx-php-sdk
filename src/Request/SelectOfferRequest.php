<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\ValueObject\OfferId;

/** Body for POST /v1/shipments/{id}/select_offer. */
final class SelectOfferRequest implements RequestDtoInterface
{
    public function __construct(public readonly OfferId $offerId)
    {
    }

    /**
     * @return array{offer_id: int}
     */
    public function jsonSerialize(): array
    {
        return ['offer_id' => $this->offerId->value];
    }
}
