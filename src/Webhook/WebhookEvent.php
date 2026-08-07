<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** Webhook `event` field (extensible; unknown values do not throw). */
final class WebhookEvent extends ExtensibleEnum
{
    public const SHIPMENT_CONFIRMED = 'shipment_confirmed';
    public const SHIPMENT_STATUS_CHANGED = 'shipment_status_changed';
    public const OFFERS_PREPARED = 'offers_prepared';

    /** @return list<string> */
    public static function knownValues(): array
    {
        return [
            self::SHIPMENT_CONFIRMED,
            self::SHIPMENT_STATUS_CHANGED,
            self::OFFERS_PREPARED,
        ];
    }

    public static function shipmentConfirmed(): self
    {
        return self::fromString(self::SHIPMENT_CONFIRMED);
    }

    public static function shipmentStatusChanged(): self
    {
        return self::fromString(self::SHIPMENT_STATUS_CHANGED);
    }

    public static function offersPrepared(): self
    {
        return self::fromString(self::OFFERS_PREPARED);
    }
}
