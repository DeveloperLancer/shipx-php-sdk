<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

use DevLancer\ShipX\Model\Shipment\Offer;
use DevLancer\ShipX\ValueObject\ShipmentId;

/** Payload for `offers_prepared` (offer-mode). */
final class OffersPreparedPayload implements WebhookPayloadInterface
{
    /**
     * @param list<Offer> $offers
     */
    public function __construct(
        public readonly ShipmentId $shipmentId,
        public readonly array $offers = [],
    ) {
    }
}
