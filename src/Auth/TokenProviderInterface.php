<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Auth;

/** Supplies a ShipX bearer token for authenticated requests. */
interface TokenProviderInterface
{
    public function getAccessToken(): AccessToken;
}
