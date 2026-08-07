<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model;

/** ShipX service identifier (extensible). */
final class Service extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return [
            'inpost_locker_standard',
            'inpost_locker_pass_thru',
            'inpost_locker_allegro',
            'inpost_locker_standard_smart',
            'inpost_locker_allegro_smart',
            'inpost_locker_customer_service_point',
            'inpost_courier_standard',
            'inpost_courier_express_1000',
            'inpost_courier_express_1200',
            'inpost_courier_express_1700',
            'inpost_courier_palette',
            'inpost_courier_c2c',
            'inpost_courier_allegro',
            'inpost_letter_allegro',
        ];
    }
}
