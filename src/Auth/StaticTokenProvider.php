<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Auth;

/** Fixed token provider for Parcel Manager API tokens. */
final class StaticTokenProvider implements TokenProviderInterface
{
    public function __construct(private readonly AccessToken $accessToken)
    {
    }

    public static function fromString(string $token): self
    {
        return new self(new AccessToken($token));
    }

    public function getAccessToken(): AccessToken
    {
        return $this->accessToken;
    }
}
