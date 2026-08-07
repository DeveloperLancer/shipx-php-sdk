<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Auth;

use DevLancer\ShipX\Exception\ConfigurationException;

/** Opaque long-lived Parcel Manager bearer token. */
final class AccessToken
{
    public function __construct(public readonly string $value)
    {
        if ($value === '') {
            throw new ConfigurationException('The access token value must not be empty.');
        }
    }
}
