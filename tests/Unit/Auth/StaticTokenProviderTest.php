<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Auth;

use DevLancer\ShipX\Auth\AccessToken;
use DevLancer\ShipX\Auth\StaticTokenProvider;
use PHPUnit\Framework\TestCase;

final class StaticTokenProviderTest extends TestCase
{
    public function testReturnsSameAccessTokenInstance(): void
    {
        $token = new AccessToken('abc');
        $provider = new StaticTokenProvider($token);

        self::assertSame($token, $provider->getAccessToken());
        self::assertSame($token, $provider->getAccessToken());
    }

    public function testFromStringWrapsValue(): void
    {
        $provider = StaticTokenProvider::fromString('from-string');

        self::assertSame('from-string', $provider->getAccessToken()->value);
    }
}
