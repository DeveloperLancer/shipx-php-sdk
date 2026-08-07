<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** Shipment lifecycle status (extensible). */
final class ShipmentStatus extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return [
            'created',
            'offers_prepared',
            'offer_selected',
            'confirmed',
            'dispatched_by_sender',
            'collected_from_sender',
            'taken_by_courier',
            'adopted_at_source_branch',
            'sent_from_source_branch',
            'out_for_delivery',
            'ready_to_pickup',
            'delivered',
            'returned_to_sender',
            'canceled',
            'undelivered',
            'rejected_by_receiver',
            'avizo',
            'claimed',
            'redirect_to_box',
            'other',
        ];
    }
}
