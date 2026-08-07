<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** Payment / booking transaction status (extensible). */
final class TransactionStatus extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return ['initiated', 'success', 'failure'];
    }
}
