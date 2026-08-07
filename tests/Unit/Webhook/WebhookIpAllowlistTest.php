<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Webhook;

use DevLancer\ShipX\Webhook\WebhookIpAllowlist;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WebhookIpAllowlistTest extends TestCase
{
    #[Test]
    public function cidrConstantIsDocumentedShape(): void
    {
        self::assertMatchesRegularExpression(
            '/^\d{1,3}(?:\.\d{1,3}){3}\/\d{1,2}$/',
            WebhookIpAllowlist::CIDR,
        );
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function ipProvider(): iterable
    {
        yield 'network address' => ['91.216.25.0', true];
        yield 'mid range' => ['91.216.25.100', true];
        yield 'broadcast' => ['91.216.25.255', true];
        yield 'below range' => ['91.216.24.255', false];
        yield 'above range' => ['91.216.26.0', false];
        yield 'unrelated' => ['8.8.8.8', false];
        yield 'invalid' => ['not-an-ip', false];
        yield 'ipv6' => ['2001:db8::1', false];
    }

    #[DataProvider('ipProvider')]
    #[Test]
    public function containsMatchesExpected(string $ip, bool $expected): void
    {
        self::assertSame($expected, WebhookIpAllowlist::contains($ip));
    }
}
