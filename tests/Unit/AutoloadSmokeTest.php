<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AutoloadSmokeTest extends TestCase
{
    public function testPhpVersionIsAtLeast81(): void
    {
        self::assertTrue(
            version_compare(PHP_VERSION, '8.1.0', '>='),
            sprintf('Expected PHP >= 8.1, got %s', PHP_VERSION),
        );
    }

    public function testComposerAutoloadDefinesShipXNamespacePrefix(): void
    {
        $autoload = require dirname(__DIR__, 2) . '/vendor/composer/autoload_psr4.php';

        self::assertArrayHasKey('DevLancer\\ShipX\\', $autoload);
        self::assertNotEmpty($autoload['DevLancer\\ShipX\\']);
    }
}
