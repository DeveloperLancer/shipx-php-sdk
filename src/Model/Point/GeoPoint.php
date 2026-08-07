<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Point;

/** Geographic coordinates (Points location). */
final class GeoPoint
{
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
    ) {
    }
}
