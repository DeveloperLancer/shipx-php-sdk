<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Auth;

use DevLancer\ShipX\Auth\AccessToken;
use DevLancer\ShipX\Exception\ConfigurationException;
use PHPUnit\Framework\TestCase;

final class AccessTokenTest extends TestCase
{
    public function testAcceptsNonEmptyValue(): void
    {
        $token = new AccessToken('secret-token');

        self::assertSame('secret-token', $token->value);
    }

    public function testRejectsEmptyValue(): void
    {
        $this->expectException(ConfigurationException::class);
        new AccessToken('');
    }
}
