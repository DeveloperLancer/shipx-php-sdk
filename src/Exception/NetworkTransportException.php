<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** Network-level failure (DNS, connection, timeout before response). */
final class NetworkTransportException extends TransportException
{
}
