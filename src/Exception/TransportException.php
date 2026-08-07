<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** PSR-18 client failure before a usable API response was available. */
class TransportException extends ShipXException
{
}
