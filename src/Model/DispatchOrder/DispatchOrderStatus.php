<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\DispatchOrder;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** Dispatch order lifecycle status (extensible). */
final class DispatchOrderStatus extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return ['new', 'sent'];
    }
}
