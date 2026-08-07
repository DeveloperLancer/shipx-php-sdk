<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Environment;

use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\ConfigurationException;
use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    public function testProvidesOfficialEnvironments(): void
    {
        $sandbox = Environment::sandbox();
        $production = Environment::production();

        self::assertSame('sandbox', $sandbox->id);
        self::assertSame('https://sandbox-api-shipx-pl.easypack24.net', $sandbox->apiBaseUrl);
        self::assertSame('production', $production->id);
        self::assertSame('https://api-shipx-pl.easypack24.net', $production->apiBaseUrl);
    }

    public function testCustomTrimsTrailingSlashAndAllowsLoopbackHttp(): void
    {
        $environment = Environment::custom('local', 'http://127.0.0.1:8080/');

        self::assertSame('local', $environment->id);
        self::assertSame('http://127.0.0.1:8080', $environment->apiBaseUrl);
    }

    public function testRejectsReservedCustomId(): void
    {
        $this->expectException(ConfigurationException::class);
        Environment::custom('sandbox', 'https://example.test');
    }

    public function testRejectsInvalidCustomId(): void
    {
        $this->expectException(ConfigurationException::class);
        Environment::custom('Bad Id', 'https://example.test');
    }

    public function testRejectsNonLoopbackHttp(): void
    {
        $this->expectException(ConfigurationException::class);
        Environment::custom('remote', 'http://example.test');
    }

    public function testRejectsUrlWithQuery(): void
    {
        $this->expectException(ConfigurationException::class);
        Environment::custom('local', 'https://example.test?x=1');
    }
}
