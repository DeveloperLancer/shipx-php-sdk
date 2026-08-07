<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Http;

use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Exception\MissingOptionalDependencyException;
use DevLancer\ShipX\Http\GuzzleHttpClientFactory;
use DevLancer\ShipX\Http\SymfonyHttpClientFactory;
use PHPUnit\Framework\TestCase;

final class HttpClientFactoryTest extends TestCase
{
    public function testSymfonyFactoryCreatesDependencies(): void
    {
        $this->expectNotToPerformAssertions();
        SymfonyHttpClientFactory::create(15.0);
    }

    public function testSymfonyFactoryRejectsInvalidTimeout(): void
    {
        $this->expectException(ConfigurationException::class);
        SymfonyHttpClientFactory::create(0.0);
    }

    public function testGuzzleFactoryFailsWhenPackageMissing(): void
    {
        if (class_exists(\GuzzleHttp\Client::class)) {
            self::markTestSkipped('Guzzle is installed in this environment.');
        }

        $this->expectException(MissingOptionalDependencyException::class);
        GuzzleHttpClientFactory::create();
    }
}
